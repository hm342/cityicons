<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NominationFormField extends Model
{
    use HasFactory;

    public const TYPES = [
        'text' => 'Short Answer (Text)',
        'textarea' => 'Paragraph (Long Answer)',
        'select' => 'Dropdown Choice',
        'email' => 'Email Address',
        'tel' => 'Phone Number',
        'url' => 'Website / Social URL',
        'file' => 'Portrait / Document Upload',
        'checkbox' => 'Consent / Confirmation Checkbox',
    ];

    protected $fillable = [
        'field_key',
        'label',
        'type',
        'section_title',
        'placeholder',
        'helper_text',
        'options',
        'is_required',
        'is_active',
        'is_core',
        'width',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'is_core' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Ensure canonical editorial nomination fields exist in the table.
     */
    public static function ensureDefaults(): void
    {
        if (self::count() > 0) {
            return;
        }

        $defaults = [
            // Section 1: Nominee Information
            ['field_key' => 'nominee_name', 'label' => "Nominee's Full Name", 'type' => 'text', 'section_title' => '1. Nominee Information', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 10],
            ['field_key' => 'public_name', 'label' => 'Public / Brand Name (Optional)', 'type' => 'text', 'section_title' => '1. Nominee Information', 'width' => 'half', 'is_required' => false, 'is_core' => false, 'sort_order' => 20],
            ['field_key' => 'profession', 'label' => 'Profession or Primary Work', 'type' => 'text', 'section_title' => '1. Nominee Information', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 30],
            ['field_key' => 'city_connection', 'label' => 'City Connection', 'type' => 'text', 'section_title' => '1. Nominee Information', 'placeholder' => 'e.g., Bhavnagar, Mumbai, Ahmedabad', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 40],
            ['field_key' => 'category', 'label' => 'Category or Field', 'type' => 'select', 'section_title' => '1. Nominee Information', 'options' => ['Fashion', 'Art', 'Architecture', 'Sports', 'Culture', 'Heritage', 'Business', 'Literature', 'Cuisine', 'Philanthropy', 'Innovation', 'Other'], 'width' => 'full', 'is_required' => true, 'is_core' => true, 'sort_order' => 50],
            ['field_key' => 'about_nominee', 'label' => 'About the Nominee', 'type' => 'textarea', 'section_title' => '1. Nominee Information', 'width' => 'full', 'is_required' => true, 'is_core' => true, 'sort_order' => 60],
            ['field_key' => 'achievements', 'label' => 'Key Achievements & Impact', 'type' => 'textarea', 'section_title' => '1. Nominee Information', 'width' => 'full', 'is_required' => true, 'is_core' => false, 'sort_order' => 70],
            ['field_key' => 'supporting_links', 'label' => 'Supporting Links', 'type' => 'text', 'section_title' => '1. Nominee Information', 'placeholder' => 'News articles, publications, awards', 'width' => 'half', 'is_required' => false, 'is_core' => false, 'sort_order' => 80],
            ['field_key' => 'profile_link', 'label' => 'Official Website or Social Profile', 'type' => 'url', 'section_title' => '1. Nominee Information', 'placeholder' => 'https://', 'width' => 'half', 'is_required' => false, 'is_core' => false, 'sort_order' => 90],
            ['field_key' => 'documents', 'label' => 'Supporting Document or Portrait (Optional, PDF/JPG/PNG max 5MB)', 'type' => 'file', 'section_title' => '1. Nominee Information', 'width' => 'full', 'is_required' => false, 'is_core' => false, 'sort_order' => 100],
            ['field_key' => 'why_documented', 'label' => 'Why should this story be documented?', 'type' => 'textarea', 'section_title' => '1. Nominee Information', 'width' => 'full', 'is_required' => true, 'is_core' => false, 'sort_order' => 110],

            // Section 2: Nominator Details
            ['field_key' => 'nominator_name', 'label' => "Nominator's Name", 'type' => 'text', 'section_title' => '2. Nominator Details', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 120],
            ['field_key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'section_title' => '2. Nominator Details', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 130],
            ['field_key' => 'phone', 'label' => 'Contact Number', 'type' => 'tel', 'section_title' => '2. Nominator Details', 'width' => 'half', 'is_required' => true, 'is_core' => true, 'sort_order' => 140],
            ['field_key' => 'relationship_to_nominee', 'label' => 'Relationship to Nominee (Optional)', 'type' => 'text', 'section_title' => '2. Nominator Details', 'placeholder' => 'e.g., Colleague, Patron, Self-Nomination', 'width' => 'half', 'is_required' => false, 'is_core' => false, 'sort_order' => 150],

            // Section 3: Consent & Confirmations
            ['field_key' => 'confirm_accurate', 'label' => 'I confirm that the submitted information is accurate to the best of my knowledge.', 'type' => 'checkbox', 'section_title' => '3. Consent & Confirmations', 'width' => 'full', 'is_required' => true, 'is_core' => true, 'sort_order' => 160],
            ['field_key' => 'confirm_permission', 'label' => 'I confirm that I have permission to submit the supporting material.', 'type' => 'checkbox', 'section_title' => '3. Consent & Confirmations', 'width' => 'full', 'is_required' => true, 'is_core' => false, 'sort_order' => 170],
            ['field_key' => 'confirm_editorial', 'label' => 'I consent to the use of this information for editorial review.', 'type' => 'checkbox', 'section_title' => '3. Consent & Confirmations', 'width' => 'full', 'is_required' => true, 'is_core' => true, 'sort_order' => 180],
            ['field_key' => 'confirm_privacy', 'label' => 'I agree to the Privacy Policy and editorial verification process.', 'type' => 'checkbox', 'section_title' => '3. Consent & Confirmations', 'width' => 'full', 'is_required' => true, 'is_core' => true, 'sort_order' => 190],
            ['field_key' => 'opt_newsletter', 'label' => 'Receive occasional editorial updates from CityIcons (optional).', 'type' => 'checkbox', 'section_title' => '3. Consent & Confirmations', 'width' => 'full', 'is_required' => false, 'is_core' => false, 'sort_order' => 200],
        ];

        foreach ($defaults as $row) {
            self::create($row);
        }
    }
}
