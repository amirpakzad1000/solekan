<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Media\Application\DTOs\ChunkedUploadResult;
use Studiobarg\Media\Application\DTOs\UploadChunkDTO;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Domain\Exceptions\InvalidMediaException;
use Studiobarg\Media\Domain\Services\MediaValidator;

/**
 * Enterprise Chunked Media Upload Service
 *
 * Implements resilient chunked upload streaming for large files (videos, high-res galleries, archives).
 * - Avoids PHP memory exhaustion via buffered file streaming (O(1) memory usage).
 * - Verifies chunk integrity and tracks progression in an upload manifest.
 * - Reassembles and executes deep binary inspection (MediaValidator) on the complete file.
 * - Dispatches MediaUploadRequested domain event ONLY once the entire file is verified.
 */
class ChunkedMediaUploadService
{
    private const CHUNK_STREAM_BUFFER_SIZE = 65536; // 64 KB

    public function __construct(
        private readonly MediaValidator            $validator,
        private readonly MediaStorageInterface    $storage,
        private readonly MediaRepositoryInterface $repository,
    ) {}

    /**
     * Process an incoming upload chunk.
     *
     * @param UploadChunkDTO $chunkDto
     * @return ChunkedUploadResult
     * @throws InvalidMediaException
     * @throws \RuntimeException
     */
    public function handleChunk(UploadChunkDTO $chunkDto): ChunkedUploadResult
    {
        if (!$chunkDto->chunkFile->isValid()) {
            throw new \RuntimeException("Uploaded chunk failed validation: " . $chunkDto->chunkFile->getErrorMessage());
        }

        $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
        $safeUploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $chunkDto->uploadId);
        $chunkDir = 'chunks/' . $safeUploadId;

        // 1. Store the individual chunk part file
        $partFileName = sprintf('%s/chunk_%05d.part', $chunkDir, $chunkDto->chunkIndex);
        $realPath = $chunkDto->chunkFile->getRealPath();
        $chunkPath = ($realPath !== false && $realPath !== '') ? $realPath : $chunkDto->chunkFile->getPathname();
        $chunkStream = fopen($chunkPath, 'rb');
        if ($chunkStream === false) {
            throw new \RuntimeException("Unable to open chunk source file for reading.");
        }

        $tempDisk->put($partFileName, $chunkStream);
        if (is_resource($chunkStream)) {
            fclose($chunkStream);
        }

        // 2. Read and update manifest
        $manifestPath = $chunkDir . '/manifest.json';
        $manifest = $this->loadManifest($tempDisk, $manifestPath, $chunkDto);

        $existingOwner = $manifest['uploaded_by'] ?? null;
        if ($existingOwner !== null && (string) $existingOwner !== (string) $chunkDto->context->uploadedBy) {
            throw new AuthorizationException('You do not own this chunked upload session.');
        }

        $partSize = (int) $tempDisk->size($partFileName);
        $manifest['chunks'][$chunkDto->chunkIndex] = [
            'index' => $chunkDto->chunkIndex,
            'size'  => $partSize,
            'time'  => time(),
        ];
        $manifest['received_bytes'] = array_sum(array_column($manifest['chunks'], 'size'));

        $this->saveManifest($tempDisk, $manifestPath, $manifest);

        // 3. Check if all chunks have been received
        $receivedCount = count($manifest['chunks']);
        if ($receivedCount < $chunkDto->totalChunks) {
            return ChunkedUploadResult::inProgress(
                uploadId: $chunkDto->uploadId,
                chunkIndex: $chunkDto->chunkIndex,
                totalChunks: $chunkDto->totalChunks,
                bytesReceived: $manifest['received_bytes']
            );
        }

        // 4. Final chunk received: Reassemble parts into single contiguous file
        return $this->assembleAndFinalize($tempDisk, $chunkDir, $manifest, $chunkDto);
    }

    /**
     * Reassemble all chunk parts, perform deep security validation, and trigger async ingestion.
     */
    private function assembleAndFinalize(
        $tempDisk,
        string $chunkDir,
        array $manifest,
        UploadChunkDTO $chunkDto
    ): ChunkedUploadResult {
        $safeOriginalName = basename(str_replace(["\0", '\\'], ['', '/'], $chunkDto->fileName));
        $rawExt = strtolower((string) pathinfo($safeOriginalName, PATHINFO_EXTENSION));
        $safeExt = preg_replace('/[^a-z0-9]/', '', $rawExt) ?: 'bin';
        $assembledRelativePath = $chunkDir . '/assembled_' . (string) Str::ulid() . '.' . $safeExt;
        $fullAssembledPath = $tempDisk->path($assembledRelativePath);

        // Stream and append chunks in strict sequential order
        $outputHandle = fopen($fullAssembledPath, 'wb');
        if ($outputHandle === false) {
            throw new \RuntimeException("Failed to create assembled target file at: {$fullAssembledPath}");
        }

        for ($i = 0; $i < $chunkDto->totalChunks; $i++) {
            $partRelativePath = sprintf('%s/chunk_%05d.part', $chunkDir, $i);
            if (!$tempDisk->exists($partRelativePath)) {
                fclose($outputHandle);
                @unlink($fullAssembledPath);
                throw new \RuntimeException("Missing chunk [{$i}] during reassembly.");
            }

            $partFullPath = $tempDisk->path($partRelativePath);
            $partHandle = fopen($partFullPath, 'rb');
            if ($partHandle === false) {
                fclose($outputHandle);
                @unlink($fullAssembledPath);
                throw new \RuntimeException("Failed to read part [{$i}] for reassembly.");
            }

            while (!feof($partHandle)) {
                $buffer = fread($partHandle, self::CHUNK_STREAM_BUFFER_SIZE);
                if ($buffer !== false && $buffer !== '') {
                    fwrite($outputHandle, $buffer);
                }
            }

            fclose($partHandle);
        }

        fclose($outputHandle);

        // 5. Total file size validation
        $actualTotalSize = (int) filesize($fullAssembledPath);
        if ($chunkDto->totalSize > 0 && $actualTotalSize !== $chunkDto->totalSize) {
            $this->cleanUpDirectory($tempDisk, $chunkDir);
            throw new \RuntimeException(
                "Assembled file size ({$actualTotalSize} bytes) does not match expected total size ({$chunkDto->totalSize} bytes)."
            );
        }

        // 6. Wrap in UploadedFile for deep security binary validation
        $assembledUploadedFile = new UploadedFile(
            path: $fullAssembledPath,
            originalName: $chunkDto->fileName,
            mimeType: null,
            error: null,
            test: true
        );

        try {
            $this->validator->validate($assembledUploadedFile);
        } catch (\Throwable $e) {
            $this->cleanUpDirectory($tempDisk, $chunkDir);
            throw $e;
        }

        // 7. Deduplication check via SHA-256 hash
        $hash = hash_file('sha256', $fullAssembledPath);
        $existing = $this->repository->findByContentHash($hash);
        if ($existing !== null && !$existing->isFailed()) {
            $this->cleanUpDirectory($tempDisk, $chunkDir);
            return ChunkedUploadResult::completed(
                uploadId: $chunkDto->uploadId,
                totalChunks: $chunkDto->totalChunks,
                totalBytes: $actualTotalSize,
                media: $existing->withDuplicateReused(true)
            );
        }

        // 8. Stage assembled file to temporary storage
        $stagedTempPath = $this->storage->stage($assembledUploadedFile);

        // 9. Persist initial 'pending' record in database
        $dto = $this->storage->storeInitial(
            file: $assembledUploadedFile,
            tempPath: $stagedTempPath,
            context: $chunkDto->context,
            contentHash: $hash
        );

        // 10. Clean up chunk parts and manifest
        $this->cleanUpDirectory($tempDisk, $chunkDir);

        // 11. Dispatch Domain Event to trigger asynchronous processing in background
        event(new MediaUploadRequested($dto, $stagedTempPath, $chunkDto->context));

        Log::info('ChunkedMediaUploadService: File reassembled, validated, and staged successfully', [
            'upload_id'  => $chunkDto->uploadId,
            'media_id'   => $dto->id,
            'total_size' => $actualTotalSize,
        ]);

        return ChunkedUploadResult::completed(
            uploadId: $chunkDto->uploadId,
            totalChunks: $chunkDto->totalChunks,
            totalBytes: $actualTotalSize,
            media: $dto
        );
    }

    /**
     * Assert ownership for an active chunked upload session before status/cancel/resume.
     *
     * @throws AuthorizationException
     */
    public function assertOwnership(string $uploadId, string|int|null $actorId, bool $isAdmin = false): void
    {
        if ($isAdmin) {
            return;
        }

        if ($actorId === null) {
            throw new AuthorizationException('Authentication is required to access upload sessions.');
        }

        $safeUploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $uploadId);
        $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
        $manifestPath = 'chunks/' . $safeUploadId . '/manifest.json';

        if (!$tempDisk->exists($manifestPath)) {
            return;
        }

        $data = json_decode((string) $tempDisk->get($manifestPath), true) ?: [];
        $ownerId = $data['uploaded_by'] ?? null;
        if ($ownerId !== null && (string) $ownerId !== (string) $actorId) {
            throw new AuthorizationException('You do not own this chunked upload session.');
        }
    }

    /**
     * Abort and clean up temporary chunk staging for a cancelled upload.
     *
     * @throws AuthorizationException
     */
    public function cancel(string $uploadId, string|int|null $actorId = null, bool $isAdmin = false): void
    {
        $safeUploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $uploadId);
        $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
        $chunkDir = 'chunks/' . $safeUploadId;
        $manifestPath = $chunkDir . '/manifest.json';

        if ($actorId !== null && !$isAdmin && $tempDisk->exists($manifestPath)) {
            $data = json_decode((string) $tempDisk->get($manifestPath), true) ?: [];
            $ownerId = $data['uploaded_by'] ?? null;
            if ($ownerId !== null && (string) $ownerId !== (string) $actorId) {
                throw new AuthorizationException('You do not have permission to cancel this upload session.');
            }
        }

        $this->cleanUpDirectory($tempDisk, $chunkDir);

        Log::info('ChunkedMediaUploadService: Upload session cancelled and purged', [
            'upload_id' => $uploadId,
        ]);
    }

    /**
     * Retrieve status of a chunked upload session.
     *
     * @throws AuthorizationException
     */
    public function getStatus(string $uploadId, string|int|null $actorId = null, bool $isAdmin = false): array
    {
        $safeUploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $uploadId);
        $tempDisk = Storage::disk((string) config('media.temp_disk', 'local'));
        $manifestPath = 'chunks/' . $safeUploadId . '/manifest.json';

        if (!$tempDisk->exists($manifestPath)) {
            return ['status' => 'not_found'];
        }

        $data = json_decode((string) $tempDisk->get($manifestPath), true) ?: [];
        $ownerId = $data['uploaded_by'] ?? null;
        if ($actorId !== null && !$isAdmin && $ownerId !== null && (string) $ownerId !== (string) $actorId) {
            throw new AuthorizationException('You do not have permission to view this upload session.');
        }

        return [
            'status'         => 'in_progress',
            'upload_id'      => $uploadId,
            'total_chunks'   => $data['total_chunks'] ?? 0,
            'received_count' => count($data['chunks'] ?? []),
            'received_bytes' => $data['received_bytes'] ?? 0,
            'total_size'     => $data['total_size'] ?? 0,
        ];
    }

    private function loadManifest($tempDisk, string $manifestPath, UploadChunkDTO $chunkDto): array
    {
        if ($tempDisk->exists($manifestPath)) {
            $content = $tempDisk->get($manifestPath);
            $parsed = json_decode((string) $content, true);
            if (is_array($parsed)) {
                return $parsed;
            }
        }

        return [
            'upload_id'      => $chunkDto->uploadId,
            'file_name'      => basename(str_replace(["\0", '\\'], ['', '/'], $chunkDto->fileName)),
            'uploaded_by'    => $chunkDto->context->uploadedBy,
            'total_chunks'   => $chunkDto->totalChunks,
            'total_size'     => $chunkDto->totalSize,
            'chunks'         => [],
            'received_bytes' => 0,
            'created_at'     => time(),
        ];
    }

    private function saveManifest($tempDisk, string $manifestPath, array $manifest): void
    {
        $tempDisk->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT));
    }

    private function cleanUpDirectory($tempDisk, string $dir): void
    {
        try {
            $tempDisk->deleteDirectory($dir);
        } catch (\Throwable $e) {
            Log::warning("ChunkedMediaUploadService: Could not delete chunk directory {$dir}: " . $e->getMessage());
        }
    }
}

