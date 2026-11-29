<?php

return [
    'import_action_heading' => 'Import spreadsheet',
    'import_action_description' => 'Import data into the database from an Excel or CSV file',
    'excel_data' => 'Spreadsheet',
    'download_sample_excel_file' => 'Download sample file',

    'import_failed' => 'Import failed',
    'import_warning' => 'Import warning',
    'import_information' => 'Import information',
    'import_success' => 'Import complete',
    'import_success_message' => 'The file was imported successfully.',

    'validation_failed' => '{1} :message Row: :rows.|[2,*] :message Rows: :rows.',
    'validation_nothing_saved' => 'No rows were saved. Fix these rows and upload the file again:',
    'validation_more_rows' => '{1} :rows and 1 more|[2,*] :rows and :count more',

    'import_stopped_at_row' => 'The import stopped at row :row.',
    'import_rolled_back' => 'No rows were saved.',
    'import_saved_rows' => '{0} No rows were saved before the error.|{1} 1 row was saved before the error.|[2,*] :count rows were saved before the error.',
    'use_transaction_hint' => 'Call useTransaction() on the action to save all rows or none.',
    'import_nothing_imported' => 'The file has no rows to import.',
    'import_success_count' => '{1} 1 row was imported.|[2,*] :count rows were imported.',
    'unsupported_file_type' => 'Upload an .xlsx, .xls or .csv file.',
    'import_error' => 'The file could not be imported. The error was reported to the application log.',

    'file_empty_error' => 'The uploaded file is empty or has no valid data.',
    'header_read_error' => 'Unable to read the header row from the uploaded file.',
    'missing_headers_error' => 'Missing required headers: :missing. Expected headers: :expected.',
];
