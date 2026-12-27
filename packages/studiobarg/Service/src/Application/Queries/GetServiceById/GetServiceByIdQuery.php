<?php


namespace Studiobarg\Service\Application\Queries\GetServiceById;

class GetServiceByIdQuery
{
    public readonly int $id;

    /**
     * @param int $id شناسه سرویسی که باید دریافت شود
     */
    public function __construct(int $id)
    {
        $this->id = $id;
    }
}
