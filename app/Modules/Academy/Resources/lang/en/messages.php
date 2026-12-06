<?php

declare(strict_types=1);

return [
    'teams' => [
        'create_title' => 'New Team',
        'edit_title' => 'Edit :name',
        'created' => 'Team :name has been created.',
        'updated' => 'Team :name has been updated.',
        'deleted' => 'Team has been deleted.',
        'age_single' => '{1} 1 year|[2,*] :count years',
        'age_range' => '[1,*] :min–:max years',
        'columns' => [
            'team' => 'Team',
            'ages' => 'Ages',
            'coach' => 'Coach',
            'players' => 'Players',
            'training_days' => 'Training days',
            'pitch' => 'Pitch',
            'competitions' => 'Competitions',
            'actions' => 'Actions',
        ],
        'fields' => [
            'details_section' => 'Team details',
            'name_ar' => 'Team name (Arabic)',
            'name_en' => 'Team name (English)',
            'name_hint' => 'Leave both empty with a birth year to generate names automatically.',
            'coach' => 'Coach',
            'no_coach' => 'Unassigned',
            'birth_year' => 'Birth year (optional)',
            'age_min' => 'Minimum age',
            'age_max' => 'Maximum age',
            'default_pitch' => 'Default pitch',
            'no_pitch' => 'No default pitch',
            'competitions' => 'Competitions',
            'new_competition' => '+ New competition',
        ],
        'danger_zone' => 'Danger zone',
        'danger_description' => 'A team can only be deleted when it has no assigned players, upcoming sessions, or fixtures.',
        'delete_title' => 'Delete Team',
        'delete_confirm' => 'Are you sure you want to delete this team?',
        'delete_button' => 'Delete team',
        'edit_link' => 'Edit',
    ],
    'competitions' => [
        'modal_title' => 'Add Competition',
        'name_ar' => 'Competition name (Arabic)',
        'name_en' => 'Competition name (English)',
        'save' => 'Add competition',
        'created' => 'Competition added.',
    ],
    'errors' => [
        'team_has_players' => 'Cannot delete a team that still has assigned players.',
        'team_has_future_sessions' => 'Cannot delete a team that has upcoming training sessions.',
        'team_has_future_fixtures' => 'Cannot delete a team that has upcoming fixtures.',
    ],
    'validation' => [
        'name_or_birth_year_required' => 'Please enter a team name or a birth year.',
    ],
];
