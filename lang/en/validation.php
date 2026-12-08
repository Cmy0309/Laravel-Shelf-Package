<?php

return [
    'get_shelf_title_by_id' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
    ],
    'create_shelf_title' => [
        'category' => [
            'required' => 'The category field is required.',
            'enum' => 'The selected category is invalid.',
        ],
        'type' => [
            'required' => 'The type field is required.',
            'string' => 'The type must be text.',
            'max' => 'The type may not be greater than :max.',
        ],
        'name' => [
            'required' => 'The name field is required.',
            'string' => 'The name must be text.',
            'max' => 'The name may not be greater than :max.',
        ],
        'original_name' => [
            'string' => 'The original name must be text.',
            'max' => 'The original name may not be greater than :max.',
        ],
        'release_status' => [
            'required' => 'The release status field is required.',
            'enum' => 'The selected release status is invalid.',
        ],
        'country' => [
            'string' => 'The country must be text.',
            'max' => 'The country may not be greater than :max.',
        ],
        'language' => [
            'string' => 'The language must be text.',
            'max' => 'The language may not be greater than :max.',
        ],
        'year' => [
            'integer' => 'The year must be a whole number.',
            'min' => 'The year must be at least :min.',
            'max' => 'The year may not be greater than :max.',
        ],
        'first_release_date' => [
            'date' => 'The first release date must be a valid date.',
        ],
        'end_date' => [
            'date' => 'The end date must be a valid date.',
        ],
        'total_seasons' => [
            'integer' => 'The total seasons must be a whole number.',
            'min' => 'The total seasons must be at least :min.',
            'max' => 'The total seasons may not be greater than :max.',
        ],
        'total_units' => [
            'integer' => 'The total units must be a whole number.',
            'min' => 'The total units must be at least :min.',
            'max' => 'The total units may not be greater than :max.',
        ],
        'length_value' => [
            'integer' => 'The length value must be a whole number.',
            'min' => 'The length value must be at least :min.',
            'max' => 'The length value may not be greater than :max.',
        ],
        'length_unit' => [
            'enum' => 'The selected length unit is invalid.',
        ],
        'summary' => [
            'string' => 'The summary must be text.',
            'max' => 'The summary may not be greater than :max.',
        ],
        'genres' => [
            'array' => 'The genres must be a list.',
            'string' => 'The genres must be text.',
            'max' => 'The genres may not be greater than :max.',
        ],
        'platforms' => [
            'array' => 'The platforms must be a list.',
        ],
        'platforms_platform' => [
            'required' => 'The platforms platform field is required.',
            'string' => 'The platforms platform must be text.',
            'max' => 'The platforms platform may not be greater than :max.',
        ],
        'platforms_url' => [
            'url' => 'The platforms url must be a valid URL.',
            'max' => 'The platforms url may not be greater than :max.',
        ],
        'platforms_region' => [
            'string' => 'The platforms region must be text.',
            'max' => 'The platforms region may not be greater than :max.',
        ],
        'names' => [
            'array' => 'The names must be a list.',
        ],
        'names_name' => [
            'required' => 'The names name field is required.',
            'string' => 'The names name must be text.',
            'max' => 'The names name may not be greater than :max.',
        ],
        'names_locale' => [
            'string' => 'The names locale must be text.',
            'max' => 'The names locale may not be greater than :max.',
        ],
        'seasons' => [
            'array' => 'The seasons must be a list.',
            'max' => 'The seasons may not be greater than :max.',
        ],
        'seasons_season_no' => [
            'integer' => 'The seasons season no must be a whole number.',
            'min' => 'The seasons season no must be at least :min.',
            'max' => 'The seasons season no may not be greater than :max.',
        ],
        'seasons_name' => [
            'string' => 'The seasons name must be text.',
            'max' => 'The seasons name may not be greater than :max.',
        ],
        'seasons_unit_count' => [
            'integer' => 'The seasons unit count must be a whole number.',
            'min' => 'The seasons unit count must be at least :min.',
            'max' => 'The seasons unit count may not be greater than :max.',
        ],
        'seasons_unit_kind' => [
            'string' => 'The seasons unit kind must be text.',
            'max' => 'The seasons unit kind may not be greater than :max.',
        ],
        'seasons_release_status' => [
            'enum' => 'The selected seasons release status is invalid.',
        ],
        'seasons_released_up_to' => [
            'integer' => 'The seasons released up to must be a whole number.',
            'min' => 'The seasons released up to must be at least :min.',
            'max' => 'The seasons released up to may not be greater than :max.',
        ],
        'seasons_first_release_date' => [
            'date' => 'The seasons first release date must be a valid date.',
        ],
    ],
    'edit_shelf_title' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
        'category' => [
            'required' => 'The category field is required.',
            'enum' => 'The selected category is invalid.',
        ],
        'type' => [
            'required' => 'The type field is required.',
            'string' => 'The type must be text.',
            'max' => 'The type may not be greater than :max.',
        ],
        'name' => [
            'required' => 'The name field is required.',
            'string' => 'The name must be text.',
            'max' => 'The name may not be greater than :max.',
        ],
        'original_name' => [
            'string' => 'The original name must be text.',
            'max' => 'The original name may not be greater than :max.',
        ],
        'release_status' => [
            'required' => 'The release status field is required.',
            'enum' => 'The selected release status is invalid.',
        ],
        'country' => [
            'string' => 'The country must be text.',
            'max' => 'The country may not be greater than :max.',
        ],
        'language' => [
            'string' => 'The language must be text.',
            'max' => 'The language may not be greater than :max.',
        ],
        'year' => [
            'integer' => 'The year must be a whole number.',
            'min' => 'The year must be at least :min.',
            'max' => 'The year may not be greater than :max.',
        ],
        'first_release_date' => [
            'date' => 'The first release date must be a valid date.',
        ],
        'end_date' => [
            'date' => 'The end date must be a valid date.',
        ],
        'total_seasons' => [
            'integer' => 'The total seasons must be a whole number.',
            'min' => 'The total seasons must be at least :min.',
            'max' => 'The total seasons may not be greater than :max.',
        ],
        'total_units' => [
            'integer' => 'The total units must be a whole number.',
            'min' => 'The total units must be at least :min.',
            'max' => 'The total units may not be greater than :max.',
        ],
        'length_value' => [
            'integer' => 'The length value must be a whole number.',
            'min' => 'The length value must be at least :min.',
            'max' => 'The length value may not be greater than :max.',
        ],
        'length_unit' => [
            'enum' => 'The selected length unit is invalid.',
        ],
        'summary' => [
            'string' => 'The summary must be text.',
            'max' => 'The summary may not be greater than :max.',
        ],
        'genres' => [
            'array' => 'The genres must be a list.',
            'string' => 'The genres must be text.',
            'max' => 'The genres may not be greater than :max.',
        ],
        'platforms' => [
            'array' => 'The platforms must be a list.',
        ],
        'platforms_platform' => [
            'required' => 'The platforms platform field is required.',
            'string' => 'The platforms platform must be text.',
            'max' => 'The platforms platform may not be greater than :max.',
        ],
        'platforms_url' => [
            'url' => 'The platforms url must be a valid URL.',
            'max' => 'The platforms url may not be greater than :max.',
        ],
        'platforms_region' => [
            'string' => 'The platforms region must be text.',
            'max' => 'The platforms region may not be greater than :max.',
        ],
        'names' => [
            'array' => 'The names must be a list.',
        ],
        'names_name' => [
            'required' => 'The names name field is required.',
            'string' => 'The names name must be text.',
            'max' => 'The names name may not be greater than :max.',
        ],
        'names_locale' => [
            'string' => 'The names locale must be text.',
            'max' => 'The names locale may not be greater than :max.',
        ],
        'unlock_fields' => [
            'array' => 'The unlock fields must be a list.',
            'string' => 'The unlock fields must be text.',
            'max' => 'The unlock fields may not be greater than :max.',
        ],
    ],
    'upload_shelf_title_image' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
        'kind' => [
            'required' => 'The kind field is required.',
            'enum' => 'The selected kind is invalid.',
        ],
        'file' => [
            'required' => 'The file field is required.',
            'image' => 'The file must be an image.',
            'max' => 'The file may not be greater than :max.',
        ],
    ],
    'save_shelf_season' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
        'id' => [
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
        'season_no' => [
            'required' => 'The season no field is required.',
            'integer' => 'The season no must be a whole number.',
            'min' => 'The season no must be at least :min.',
            'max' => 'The season no may not be greater than :max.',
        ],
        'name' => [
            'string' => 'The name must be text.',
            'max' => 'The name may not be greater than :max.',
        ],
        'unit_kind' => [
            'string' => 'The unit kind must be text.',
            'max' => 'The unit kind may not be greater than :max.',
        ],
        'unit_count' => [
            'integer' => 'The unit count must be a whole number.',
            'min' => 'The unit count must be at least :min.',
            'max' => 'The unit count may not be greater than :max.',
        ],
        'release_status' => [
            'enum' => 'The selected release status is invalid.',
        ],
        'first_release_date' => [
            'date' => 'The first release date must be a valid date.',
        ],
        'end_date' => [
            'date' => 'The end date must be a valid date.',
        ],
        'released_up_to' => [
            'integer' => 'The released up to must be a whole number.',
            'min' => 'The released up to must be at least :min.',
            'max' => 'The released up to may not be greater than :max.',
        ],
        'release_note' => [
            'string' => 'The release note must be text.',
            'max' => 'The release note may not be greater than :max.',
        ],
        'units' => [
            'array' => 'The units must be a list.',
            'max' => 'The units may not be greater than :max.',
        ],
        'units_id' => [
            'integer' => 'The units id must be a whole number.',
            'exists' => 'The selected units id does not exist.',
        ],
        'units_unit_no' => [
            'integer' => 'The units unit no must be a whole number.',
            'min' => 'The units unit no must be at least :min.',
            'max' => 'The units unit no may not be greater than :max.',
        ],
        'units_label' => [
            'string' => 'The units label must be text.',
            'max' => 'The units label may not be greater than :max.',
        ],
        'units_name' => [
            'string' => 'The units name must be text.',
            'max' => 'The units name may not be greater than :max.',
        ],
        'units_variant' => [
            'string' => 'The units variant must be text.',
            'max' => 'The units variant may not be greater than :max.',
        ],
        'units_counts_toward_progress' => [
            'boolean' => 'The units counts toward progress must be true or false.',
        ],
        'units_release_at' => [
            'date' => 'The units release at must be a valid date.',
        ],
        'units_length_value' => [
            'integer' => 'The units length value must be a whole number.',
            'min' => 'The units length value must be at least :min.',
            'max' => 'The units length value may not be greater than :max.',
        ],
        'units_length_unit' => [
            'enum' => 'The selected units length unit is invalid.',
        ],
    ],
    'delete_shelf_season' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
    ],
    'set_shelf_released_up_to' => [
        'season_id' => [
            'required' => 'The season id field is required.',
            'integer' => 'The season id must be a whole number.',
            'exists' => 'The selected season id does not exist.',
        ],
        'released_up_to' => [
            'required' => 'The released up to field is required.',
            'integer' => 'The released up to must be a whole number.',
            'min' => 'The released up to must be at least :min.',
            'max' => 'The released up to may not be greater than :max.',
        ],
    ],
    'get_shelf_record_list' => [
        'pageSize' => [
            'required' => 'The pageSize field is required.',
            'integer' => 'The pageSize must be a whole number.',
            'min' => 'The pageSize must be at least :min.',
            'max' => 'The pageSize may not be greater than :max.',
        ],
        'pageNumber' => [
            'required' => 'The pageNumber field is required.',
            'integer' => 'The pageNumber must be a whole number.',
            'min' => 'The pageNumber must be at least :min.',
        ],
        'status' => [
            'enum' => 'The selected status is invalid.',
        ],
        'type' => [
            'string' => 'The type must be text.',
            'max' => 'The type may not be greater than :max.',
        ],
        'keyword' => [
            'string' => 'The keyword must be text.',
            'max' => 'The keyword may not be greater than :max.',
        ],
        'favorite' => [
            'boolean' => 'The favorite must be true or false.',
        ],
        'filters' => [
            'array' => 'Filters must be a list.',
        ],
        'sorts' => [
            'array' => 'Sorts must be a list.',
            'item_string' => 'Each sort must be text.',
            'item_max' => 'Each sort may not be greater than :max characters.',
        ],
    ],
    'save_shelf_user_title' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
        'status' => [
            'enum' => 'The selected status is invalid.',
        ],
        'rating' => [
            'integer' => 'The rating must be a whole number.',
            'min' => 'The rating must be at least :min.',
            'max' => 'The rating may not be greater than :max.',
        ],
        'is_favorite' => [
            'boolean' => 'The is favorite must be true or false.',
        ],
        'note' => [
            'string' => 'The note must be text.',
            'max' => 'The note may not be greater than :max.',
        ],
    ],
    'shelf_title_record' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
    ],
    'start_shelf_run' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
        'season_id' => [
            'integer' => 'The season id must be a whole number.',
            'exists' => 'The selected season id does not exist.',
        ],
        'platform' => [
            'string' => 'The platform must be text.',
            'max' => 'The platform may not be greater than :max.',
        ],
    ],
    'shelf_run' => [
        'run_id' => [
            'required' => 'The run id field is required.',
            'integer' => 'The run id must be a whole number.',
            'exists' => 'The selected run id does not exist.',
        ],
    ],
    'update_shelf_run' => [
        'run_id' => [
            'required' => 'The run id field is required.',
            'integer' => 'The run id must be a whole number.',
            'exists' => 'The selected run id does not exist.',
        ],
        'status' => [
            'enum' => 'The selected status is invalid.',
        ],
        'platform' => [
            'string' => 'The platform must be text.',
            'max' => 'The platform may not be greater than :max.',
        ],
        'note' => [
            'string' => 'The note must be text.',
            'max' => 'The note may not be greater than :max.',
        ],
    ],
    'toggle_shelf_unit' => [
        'run_id' => [
            'required' => 'The run id field is required.',
            'integer' => 'The run id must be a whole number.',
            'exists' => 'The selected run id does not exist.',
        ],
        'unit_id' => [
            'required' => 'The unit id field is required.',
            'integer' => 'The unit id must be a whole number.',
            'exists' => 'The selected unit id does not exist.',
        ],
        'is_completed' => [
            'required' => 'The is completed field is required.',
            'boolean' => 'The is completed must be true or false.',
        ],
    ],
    'mark_shelf_units_up_to' => [
        'run_id' => [
            'required' => 'The run id field is required.',
            'integer' => 'The run id must be a whole number.',
            'exists' => 'The selected run id does not exist.',
        ],
        'unit_id' => [
            'required' => 'The unit id field is required.',
            'integer' => 'The unit id must be a whole number.',
            'exists' => 'The selected unit id does not exist.',
        ],
    ],
    'save_shelf_unit_position' => [
        'run_id' => [
            'required' => 'The run id field is required.',
            'integer' => 'The run id must be a whole number.',
            'exists' => 'The selected run id does not exist.',
        ],
        'unit_id' => [
            'required' => 'The unit id field is required.',
            'integer' => 'The unit id must be a whole number.',
            'exists' => 'The selected unit id does not exist.',
        ],
        'position_value' => [
            'required' => 'The position value field is required.',
            'integer' => 'The position value must be a whole number.',
            'min' => 'The position value must be at least :min.',
            'max' => 'The position value may not be greater than :max.',
        ],
        'position_unit' => [
            'enum' => 'The selected position unit is invalid.',
        ],
        'length_value' => [
            'integer' => 'The length value must be a whole number.',
            'min' => 'The length value must be at least :min.',
            'max' => 'The length value may not be greater than :max.',
        ],
    ],
    'get_shelf_person_by_id' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
    ],
    'edit_shelf_person' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
        'name' => [
            'required' => 'The name field is required.',
            'string' => 'The name must be text.',
            'max' => 'The name may not be greater than :max.',
        ],
        'original_name' => [
            'string' => 'The original name must be text.',
            'max' => 'The original name may not be greater than :max.',
        ],
        'birth_date' => [
            'date' => 'The birth date must be a valid date.',
        ],
        'known_for_role' => [
            'string' => 'The known for role must be text.',
            'max' => 'The known for role may not be greater than :max.',
        ],
    ],
    'upload_shelf_person_image' => [
        'person_id' => [
            'required' => 'The person id field is required.',
            'integer' => 'The person id must be a whole number.',
            'exists' => 'The selected person id does not exist.',
        ],
        'file' => [
            'required' => 'The file field is required.',
            'image' => 'The file must be an image.',
            'max' => 'The file may not be greater than :max.',
        ],
    ],
    'preview_shelf_image' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'min' => 'The id must be at least :min.',
        ],
        'version_id' => [
            'integer' => 'The version id must be a whole number.',
            'min' => 'The version id must be at least :min.',
        ],
    ],
    'search_shelf_providers' => [
        'keyword' => [
            'required' => 'The keyword field is required.',
            'string' => 'The keyword must be text.',
            'max' => 'The keyword may not be greater than :max.',
        ],
        'page' => [
            'integer' => 'The page must be a whole number.',
            'min' => 'The page must be at least :min.',
            'max' => 'The page may not be greater than :max.',
        ],
    ],
    'get_shelf_discover_list' => [
        'tab' => [
            'required' => 'The tab field is required.',
            'in' => 'The selected tab is invalid.',
        ],
        'page' => [
            'integer' => 'The page must be a whole number.',
            'min' => 'The page must be at least :min.',
            'max' => 'The page may not be greater than :max.',
        ],
        'year' => [
            'integer' => 'The year must be a whole number.',
            'min' => 'The year must be at least :min.',
            'max' => 'The year may not be greater than :max.',
        ],
        'season' => [
            'in' => 'The selected season is invalid.',
        ],
        'country' => [
            'string' => 'The country must be text.',
            'max' => 'The country may not be greater than :max.',
        ],
        'type' => [
            'string' => 'The type must be text.',
            'max' => 'The type may not be greater than :max.',
        ],
    ],
    'import_shelf_title' => [
        'refs' => [
            'required' => 'The refs field is required.',
            'array' => 'The refs must be a list.',
            'min' => 'The refs must be at least :min.',
            'max' => 'The refs may not be greater than :max.',
        ],
        'refs_provider' => [
            'required' => 'The refs provider field is required.',
            'string' => 'The refs provider must be text.',
            'max' => 'The refs provider may not be greater than :max.',
        ],
        'refs_external_type' => [
            'required' => 'The refs external type field is required.',
            'string' => 'The refs external type must be text.',
            'max' => 'The refs external type may not be greater than :max.',
        ],
        'refs_external_id' => [
            'required' => 'The refs external id field is required.',
            'string' => 'The refs external id must be text.',
            'max' => 'The refs external id may not be greater than :max.',
        ],
        'decision' => [
            'in' => 'The selected decision is invalid.',
        ],
        'merge_title_id' => [
            'integer' => 'The merge title id must be a whole number.',
            'exists' => 'The selected merge title id does not exist.',
        ],
        'status' => [
            'enum' => 'The selected status is invalid.',
        ],
    ],
    'batch_mark_shelf_titles' => [
        'items' => [
            'required' => 'The items field is required.',
            'array' => 'The items must be a list.',
            'min' => 'The items must be at least :min.',
            'max' => 'The items may not be greater than :max.',
        ],
        'items_title_id' => [
            'integer' => 'The items title id must be a whole number.',
            'exists' => 'The selected items title id does not exist.',
        ],
        'items_refs' => [
            'array' => 'The items refs must be a list.',
            'max' => 'The items refs may not be greater than :max.',
        ],
        'items_refs_provider' => [
            'required' => 'The items refs provider field is required.',
            'string' => 'The items refs provider must be text.',
            'max' => 'The items refs provider may not be greater than :max.',
        ],
        'items_refs_external_type' => [
            'required' => 'The items refs external type field is required.',
            'string' => 'The items refs external type must be text.',
            'max' => 'The items refs external type may not be greater than :max.',
        ],
        'items_refs_external_id' => [
            'required' => 'The items refs external id field is required.',
            'string' => 'The items refs external id must be text.',
            'max' => 'The items refs external id may not be greater than :max.',
        ],
        'status' => [
            'required' => 'The status field is required.',
            'in' => 'The selected status is invalid.',
        ],
    ],
    'sync_shelf_title' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
    ],
    'set_shelf_primary_provider' => [
        'title_id' => [
            'required' => 'The title id field is required.',
            'integer' => 'The title id must be a whole number.',
            'exists' => 'The selected title id does not exist.',
        ],
        'provider' => [
            'required' => 'The provider field is required.',
            'string' => 'The provider must be text.',
            'max' => 'The provider may not be greater than :max.',
        ],
    ],
    'merge_shelf_titles' => [
        'keep_title_id' => [
            'required' => 'The keep title id field is required.',
            'integer' => 'The keep title id must be a whole number.',
            'exists' => 'The selected keep title id does not exist.',
        ],
        'merge_title_id' => [
            'required' => 'The merge title id field is required.',
            'integer' => 'The merge title id must be a whole number.',
            'exists' => 'The selected merge title id does not exist.',
            'different' => 'The two titles must be different.',
        ],
    ],
    'get_shelf_calendar' => [
        'from' => [
            'required' => 'The from field is required.',
            'date' => 'The from must be a valid date.',
        ],
        'to' => [
            'required' => 'The to field is required.',
            'date' => 'The to must be a valid date.',
            'after_or_equal' => 'The to must be on or after the start date.',
        ],
        'scope' => [
            'in' => 'The selected scope is invalid.',
        ],
    ],
    'create_shelf_release_report' => [
        'season_id' => [
            'required' => 'The season id field is required.',
            'integer' => 'The season id must be a whole number.',
            'exists' => 'The selected season id does not exist.',
        ],
        'reported_up_to' => [
            'required' => 'The reported up to field is required.',
            'integer' => 'The reported up to must be a whole number.',
            'min' => 'The reported up to must be at least :min.',
            'max' => 'The reported up to may not be greater than :max.',
        ],
    ],
    'handle_shelf_release_report' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
        'action' => [
            'required' => 'The action field is required.',
            'in' => 'The selected action is invalid.',
        ],
    ],
    'edit_shelf_value_map' => [
        'id' => [
            'required' => 'The id field is required.',
            'integer' => 'The id must be a whole number.',
            'exists' => 'The selected id does not exist.',
        ],
        'dictionary_value' => [
            'string' => 'The dictionary value must be text.',
            'max' => 'The dictionary value may not be greater than :max.',
        ],
        'status' => [
            'required' => 'The status field is required.',
            'enum' => 'The selected status is invalid.',
        ],
    ],
];
