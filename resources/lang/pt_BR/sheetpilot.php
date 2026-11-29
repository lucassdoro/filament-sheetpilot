<?php

return [
    'import_action_heading' => 'Importar planilha',
    'import_action_description' => 'Importar dados para o banco de dados a partir de um arquivo Excel ou CSV',
    'excel_data' => 'Planilha',
    'download_sample_excel_file' => 'Baixar arquivo de exemplo',

    'import_failed' => 'Falha na importação',
    'import_warning' => 'Aviso da importação',
    'import_information' => 'Informação da importação',
    'import_success' => 'Importação concluída',
    'import_success_message' => 'O arquivo foi importado com sucesso.',

    'validation_failed' => '{1} :message Linha: :rows.|[2,*] :message Linhas: :rows.',
    'validation_nothing_saved' => 'Nenhuma linha foi gravada. Corrija estas linhas e envie o arquivo de novo:',
    'validation_more_rows' => '{1} :rows e mais 1|[2,*] :rows e mais :count',

    'import_stopped_at_row' => 'A importação parou na linha :row.',
    'import_rolled_back' => 'Nenhuma linha foi gravada.',
    'import_saved_rows' => '{0} Nenhuma linha foi gravada antes do erro.|{1} 1 linha foi gravada antes do erro.|[2,*] :count linhas foram gravadas antes do erro.',
    'use_transaction_hint' => 'Use useTransaction() na ação para gravar todas as linhas ou nenhuma.',
    'import_nothing_imported' => 'O arquivo não tem linhas para importar.',
    'import_success_count' => '{1} 1 linha foi importada.|[2,*] :count linhas foram importadas.',
    'unsupported_file_type' => 'Envie um arquivo .xlsx, .xls ou .csv.',
    'import_error' => 'Não foi possível importar o arquivo. O erro foi registrado no log da aplicação.',

    'file_empty_error' => 'O arquivo enviado está vazio ou não tem dados válidos.',
    'header_read_error' => 'Não foi possível ler o cabeçalho do arquivo enviado.',
    'missing_headers_error' => 'Faltam colunas obrigatórias: :missing. Colunas esperadas: :expected.',
];
