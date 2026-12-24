<?php

namespace App\Services\Travel;

/** General visa guidance for the visa search page: categories, steps and usual documents. */
class VisaGuidance
{
    /** @return array<int, array<string, string>> */
    public function visaServices(): array
    {
        return [
            [
                'title' => 'Tourist Visa Assistance',
                'summary' => 'Checklist guidance, document review and application preparation support for leisure travel.',
                'icon' => '✈',
            ],
            [
                'title' => 'Business Visa Assistance',
                'summary' => 'Preparation support for business visits, meetings, conferences and trade travel.',
                'icon' => '▣',
            ],
            [
                'title' => 'Student Visa Guidance',
                'summary' => 'Document and process guidance for study and academic travel routes where applicable.',
                'icon' => '◆',
            ],
        ];
    }

    /** @return array<int, array<string, string>> */
    public function visaSteps(): array
    {
        return [
            ['number' => '01', 'title' => 'Share your trip', 'summary' => 'Select passport nationality, destination and planned travel dates.'],
            ['number' => '02', 'title' => 'Review requirements', 'summary' => 'We organise the applicable checklist and explain what evidence may be needed.'],
            ['number' => '03', 'title' => 'Prepare documents', 'summary' => 'Documents are checked for completeness before any supported submission step.'],
            ['number' => '04', 'title' => 'Authority decision', 'summary' => 'Visa approval or refusal is decided only by the relevant government authority.'],
        ];
    }

    /** @return array<int, string> */
    public function visaDocuments(): array
    {
        return [
            'Valid passport and passport-size photographs',
            'Travel itinerary and accommodation evidence where required',
            'Financial or employment evidence where required',
            'Supporting letters based on the visa category',
        ];
    }
}
