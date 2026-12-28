# Auditoria do CSS do painel

Inventário de 45 views internas que usam `layouts.app`. A página `/clientes` é a referência para cabeçalho, cartões, campos, tabelas e botões. Esta verificação é do código local; a conferência visual no servidor depende da publicação.

Padrão comum: ações com altura mínima de 44 px, ícones de tabela com 36 px, ação principal amarela, ação secundária branca e exclusão vermelha. `public/css/panel.css` é carregado por último no layout do painel.

| View | CSS `<style>` local | Intervenção |
| --- | --- | --- |
| `admin/audits/index.blade.php` | Não | Template revisto |
| `admin/clientes-sem-site.blade.php` | Não | Template revisto |
| `admin/email-settings/index.blade.php` | Não | Template revisto |
| `admin/saldo-whatsapp/index.blade.php` | Não | Template revisto |
| `admin/users/create.blade.php` | Não | Template revisto |
| `admin/users/edit.blade.php` | Não | Template revisto |
| `admin/users/index.blade.php` | Não | Template revisto |
| `admin/whatsapp-comunicado/index.blade.php` | Não | Template revisto |
| `alertas.blade.php` | Não | Template revisto |
| `audits/index.blade.php` | Não | Regras comuns aplicadas |
| `auth/passwords/change.blade.php` | Não | Template revisto |
| `catalog_equipamentos/create.blade.php` | Não | Template revisto |
| `catalog_equipamentos/edit.blade.php` | Não | Template revisto |
| `catalog_equipamentos/index.blade.php` | Não | Template revisto |
| `cliente_equipamento/create.blade.php` | Não | Template revisto |
| `cliente_equipamento/edit.blade.php` | Não | Regras comuns aplicadas |
| `clientes/compensacoes.blade.php` | Não | Template revisto |
| `clientes/create.blade.php` | Não | Template revisto |
| `clientes/edit.blade.php` | Não | Template revisto |
| `clientes/ficha.blade.php` | Não | Template revisto |
| `clientes.blade.php` | Não | Template revisto |
| `cobrancas/create.blade.php` | Não | Template revisto |
| `cobrancas/index.blade.php` | Não | Template revisto |
| `cobrancas/show.blade.php` | Não | Template revisto |
| `equipamentos/create.blade.php` | Não | Regras comuns aplicadas |
| `equipamentos/relatorio.blade.php` | Não | Template revisto |
| `equipamentos.create.blade.php` | Não | Regras comuns aplicadas |
| `estoque_equipamentos/create.blade.php` | Não | Template revisto |
| `estoque_equipamentos/edit.blade.php` | Não | Template revisto |
| `estoque_equipamentos/index.blade.php` | Não | Template revisto |
| `mikrotik/detalhes-plano.blade.php` | Não | Template revisto |
| `mikrotik/diagnostico.blade.php` | Não | Template revisto |
| `mikrotik/index.blade.php` | Não | Template revisto |
| `mikrotik/site-form.blade.php` | Não | Template revisto |
| `plan_templates/create.blade.php` | Não | Template revisto |
| `plan_templates/edit.blade.php` | Não | Template revisto |
| `plan_templates/index.blade.php` | Não | Template revisto |
| `planos/create.blade.php` | Não | Regras comuns aplicadas |
| `planos/edit.blade.php` | Não | Regras comuns aplicadas |
| `planos/show.blade.php` | Não | Template revisto |
| `planos.blade.php` | Não | Template revisto |
| `relatorios/diario.blade.php` | Não | Template revisto |
| `relatorios/site-pagamentos.blade.php` | Não | Template revisto |
| `relatorios/site.blade.php` | Não | Template revisto |
| `relatorios-gerais.blade.php` | Não | Template revisto |

As views de PDF e comprovantes mantêm CSS próprio porque são documentos independentes do painel. O `dashboard.blade.php` é a referência visual e conserva os seus estilos específicos.
