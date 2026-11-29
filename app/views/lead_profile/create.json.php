<?php

/** @var \App\Models\LeadProfile $lead_profile */
$json = [
    'id' => (int) $lead_profile->id,
    'name' => $lead_profile->name,
    'description' => $lead_profile->description,
];
