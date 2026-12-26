<?php

declare(strict_types=1);

return [
    'title' => 'Tag Management',
    'list_title' => 'Tags',
    'create_title' => 'Create New Tag',
    'edit_title' => 'Edit Tag',
    'create_button' => 'Create New Tag',
    'name' => 'Name',
    'tag_name' => 'Tag Name',
    'slug' => 'Slug',
    'description' => 'Description',
    'meta_title' => 'Meta Title',
    'meta_description' => 'Meta Description',
    'created_at' => 'Created At',
    'actions' => 'Actions',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'confirm_delete' => 'Are you sure you want to delete this tag?',
    'back' => 'Back',
    'save' => 'Save',
    'guide' => 'Guide',
    'guide_text_1' => 'Tags help categorize content and can be attached to articles, products, portfolios, or any taggable entity.',
    'guide_text_2' => 'Slugs must be unique across the system.',
    'empty' => 'No tags found.',
    'slug_auto_hint' => 'Slug is auto-generated from the name. You can customize it.',
    'slug_missing_hint' => 'This tag does not have a slug yet. Saving will generate one from the name.',
    'created_msg' => 'Tag created successfully.',
    'updated_msg' => 'Tag updated successfully.',
    'deleted_msg' => 'Tag deleted successfully.',
    'validation' => [
        'name_required' => 'Tag name is required.',
        'name_max' => 'Tag name may not be greater than 191 characters.',
        'slug_unique' => 'This slug is already in use. Please choose another one.',
        'slug_max' => 'Slug may not be greater than 191 characters.',
    ],
];
