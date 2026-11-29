<?php

return [
    'import_action_heading' => '匯入試算表',
    'import_action_description' => '從 Excel 或 CSV 檔案匯入資料到資料庫',
    'excel_data' => '試算表檔案',
    'download_sample_excel_file' => '下載範例檔案',

    'import_failed' => '匯入失敗',
    'import_warning' => '匯入警告',
    'import_information' => '匯入資訊',
    'import_success' => '匯入完成',
    'import_success_message' => '檔案已成功匯入。',

    'validation_failed' => ':message 列：:rows。',
    'validation_nothing_saved' => '沒有儲存任何列。請修正以下各列後重新上傳檔案。',
    'validation_more_rows' => ':rows 等，另有 :count 列',

    'import_stopped_at_row' => '匯入在第 :row 列停止。',
    'import_rolled_back' => '沒有儲存任何列。',
    'import_saved_rows' => '{0} 發生錯誤前沒有儲存任何列。|[1,*] 發生錯誤前已儲存 :count 列。',
    'use_transaction_hint' => '在動作上呼叫 useTransaction() 可以全部儲存或全部不儲存。',
    'import_nothing_imported' => '檔案中沒有可匯入的列。',
    'import_success_count' => '已匯入 :count 列。',
    'unsupported_file_type' => '請上傳 .xlsx、.xls 或 .csv 檔案。',
    'import_error' => '無法匯入該檔案。錯誤已記錄到應用程式日誌。',

    'file_empty_error' => '上傳的檔案是空的或沒有有效資料。',
    'header_read_error' => '無法讀取上傳檔案的標題列。',
    'missing_headers_error' => '缺少必要的欄位：:missing。預期的欄位：:expected',
];
