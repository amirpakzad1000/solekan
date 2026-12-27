<?php
namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceSectionTranslationModel extends Model
{
    protected $table = 'service_section_translations';
    public $timestamps = false;

    protected $fillable = [
        'service_section_id',
        'locale',
        'title',
        'subtitle',
        'description',
        'button_text',
        'button_link',
    ];
}
