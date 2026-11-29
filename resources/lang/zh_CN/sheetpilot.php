<?php

return [
    'import_action_heading' => '导入表格',
    'import_action_description' => '从 Excel 或 CSV 文件导入数据到数据库',
    'excel_data' => '表格文件',
    'download_sample_excel_file' => '下载示例文件',

    'import_failed' => '导入失败',
    'import_warning' => '导入警告',
    'import_information' => '导入信息',
    'import_success' => '导入完成',
    'import_success_message' => '文件已成功导入。',

    'validation_failed' => ':message 行：:rows。',
    'validation_nothing_saved' => '没有保存任何行。请修正以下行后重新上传文件。',
    'validation_more_rows' => ':rows 等，另有 :count 行',

    'import_stopped_at_row' => '导入在第 :row 行停止。',
    'import_rolled_back' => '没有保存任何行。',
    'import_saved_rows' => '{0} 出错前没有保存任何行。|[1,*] 出错前已保存 :count 行。',
    'use_transaction_hint' => '在操作上调用 useTransaction() 可以全部保存或全部不保存。',
    'import_nothing_imported' => '文件中没有可导入的行。',
    'import_success_count' => '已导入 :count 行。',
    'unsupported_file_type' => '请上传 .xlsx、.xls 或 .csv 文件。',
    'import_error' => '无法导入该文件。错误已记录到应用日志。',

    'file_empty_error' => '上传的文件为空或没有有效数据。',
    'header_read_error' => '无法读取上传文件的标题行。',
    'missing_headers_error' => '缺少必需的列：:missing。预期的列：:expected',
];
