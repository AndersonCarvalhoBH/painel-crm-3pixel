<?php

function getReportManifest(): array {
    return [
        "financeiro" => [
            "label" => "Financeiro",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["tipo_mov", "categoria_id", "forma_pagamento", "status", "plano_id"]
            ],
            "kpis" => ["total_receitas", "entradas_liquidas", "total_despesas", "saldo_liquido", "taxas_asaas", "ticket_medio", "valor_em_aberto", "inadimplencia"],
            "columns" => ["data", "tipo", "categoria", "forma_pagamento", "status", "cliente", "plano", "valor"]
        ],
        "clientes" => [
            "label" => "Clientes",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "tipo", "assinatura_ativa", "hospedagem_ativa", "plano_id", "cidade", "estado"]
            ],
            "kpis" => ["clientes_ativos", "novos_periodo", "clientes_cancelados", "clientes_problema"],
            "columns" => ["nome", "email", "tipo", "status", "plano", "cidade", "estado", "data_cadastro"]
        ],
        "projetos" => [
            "label" => "Projetos",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "tipo_projeto", "responsavel_id", "prazo"]
            ],
            "kpis" => ["projetos_ativos", "projetos_concluidos", "projetos_atrasados", "tempo_medio_execucao"],
            "columns" => ["nome", "cliente", "responsavel", "status", "prazo", "situacao_prazo", "data_inicio", "data_conclusao"]
        ],
        "tarefas" => [
            "label" => "Tarefas",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "prioridade", "responsavel_id", "projeto_id"]
            ],
            "kpis" => ["tarefas_concluidas", "tarefas_atrasadas", "produtividade_responsavel"],
            "columns" => ["titulo", "projeto", "responsavel", "status", "prioridade", "vencimento", "data_criacao"]
        ],
        "chamados" => [
            "label" => "Chamados",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "prioridade", "categoria", "responsavel_id", "sla"]
            ],
            "kpis" => ["tmr_resposta", "tmr_resolucao", "chamados_por_cliente", "sla_ok_percent"],
            "columns" => ["assunto", "cliente", "responsavel", "status", "prioridade", "categoria", "sla", "data_abertura", "ultima_atualizacao"]
        ],
        "assinaturas" => [
            "label" => "Assinaturas",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "plano_id", "forma_pagamento"]
            ],
            "kpis" => ["mrr", "churn_rate", "arpu", "assinaturas_ativas"],
            "columns" => ["cliente", "plano", "status", "forma_pagamento", "proxima_cobranca", "valor", "data_inicio"]
        ],
        "hospedagem" => [
            "label" => "Hospedagens (WHM)",
            "filters" => [
                "globals" => ["data_inicial", "data_final", "preset", "cliente_id"],
                "specific" => ["status", "whm_server_id", "plano"]
            ],
            "kpis" => ["total_hospedagens", "hospedagens_ativas", "hospedagens_suspensas", "uso_disco_total"],
            "columns" => ["dominio", "usuario", "plano", "ip", "status", "uso_disco", "servidor", "data_inicio"]
        ]
    ];
}
