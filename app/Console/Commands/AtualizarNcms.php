<?php

namespace App\Console\Commands;

use App\Support\BuscaSemAcento;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Atualiza a tabela `ncms` sem apagar produtos, usuários nem relacionamentos.
 *
 * Aceita os dois formatos:
 *  - o JSON oficial bruto do Portal Único Siscomex (objeto com
 *    "Nomenclaturas", "Data_Ultima_Atualizacao_NCM" e "Ato"; códigos
 *    pontuados de vários tamanhos — só os de 8 dígitos são importados);
 *  - o arquivo filtrado do repositório (lista de {"codigo","descricao"}).
 *
 * Regras de preservação:
 *  - código novo é inserido; descrição alterada é atualizada no lugar;
 *  - código que saiu da tabela oficial só é removido se nenhum produto o
 *    usa; se algum produto usa, ele é mantido e listado como aviso, para
 *    nunca quebrar a chave estrangeira de `produtos.ncm_codigo`;
 *  - qualquer entrada inválida (código fora do padrão de 8 dígitos,
 *    descrição vazia ou código duplicado) aborta tudo antes de gravar.
 */
class AtualizarNcms extends Command
{
    protected $signature = 'ncm:atualizar
        {--arquivo= : JSON oficial bruto do Siscomex ou arquivo filtrado (padrão: database/seeders/ncms.json)}
        {--dry-run : Só mostra o que mudaria, sem gravar nada}';

    protected $description = 'Atualiza os NCMs a partir do JSON oficial sem apagar produtos nem usuários';

    public function handle(): int
    {
        $arquivo = $this->option('arquivo') ?: database_path('seeders/ncms.json');

        if (! is_file($arquivo)) {
            $this->error("Arquivo não encontrado: {$arquivo}");

            return self::FAILURE;
        }

        $dados = json_decode((string) file_get_contents($arquivo), true);

        if (! is_array($dados)) {
            $this->error('O arquivo não contém JSON válido. Nada foi alterado.');

            return self::FAILURE;
        }

        [$origem, $entradas] = $this->extrairEntradas($dados);

        if ($origem !== null) {
            $this->info("Origem: {$origem}");
        }

        // Valida tudo antes de gravar qualquer coisa.
        $novos = [];
        $erros = [];

        foreach ($entradas as $i => $entrada) {
            $codigo = is_array($entrada) ? ($entrada['codigo'] ?? null) : null;
            $descricao = is_array($entrada) ? ($entrada['descricao'] ?? null) : null;

            if (! is_string($codigo) || ! preg_match('/\A\d{8}\z/', $codigo)) {
                $erros[] = "entrada {$i}: código inválido (esperado 8 dígitos)";

                continue;
            }

            if (! is_string($descricao) || trim($descricao) === '') {
                $erros[] = "entrada {$i} ({$codigo}): descrição vazia";

                continue;
            }

            if (isset($novos[$codigo])) {
                $erros[] = "código duplicado no arquivo: {$codigo}";

                continue;
            }

            $novos[$codigo] = trim($descricao);
        }

        if ($erros !== []) {
            $this->error('Arquivo recusado, nada foi alterado:');
            foreach (array_slice($erros, 0, 20) as $erro) {
                $this->line("  - {$erro}");
            }
            if (count($erros) > 20) {
                $this->line('  - … e mais '.(count($erros) - 20).' erro(s)');
            }

            return self::FAILURE;
        }

        if ($novos === []) {
            $this->error('Nenhum código de 8 dígitos no arquivo. Nada foi alterado.');

            return self::FAILURE;
        }

        $atuais = DB::table('ncms')->pluck('descricao', 'codigo')->all();
        $emUso = DB::table('produtos')->distinct()->pluck('ncm_codigo')->flip()->all();

        $inserir = array_diff_key($novos, $atuais);
        $atualizar = [];
        foreach (array_intersect_key($novos, $atuais) as $codigo => $descricao) {
            if ($atuais[$codigo] !== $descricao) {
                $atualizar[$codigo] = $descricao;
            }
        }
        $sairam = array_diff_key($atuais, $novos);
        $remover = array_diff_key($sairam, $emUso);
        $manterEmUso = array_intersect_key($sairam, $emUso);

        $dryRun = (bool) $this->option('dry-run');
        $prefixo = $dryRun ? '[dry-run] ' : '';

        if (! $dryRun) {
            DB::transaction(function () use ($inserir, $atualizar, $remover) {
                foreach (array_chunk($inserir, 500, true) as $lote) {
                    DB::table('ncms')->insert(
                        collect($lote)->map(fn ($descricao, $codigo) => [
                            'codigo' => $codigo,
                            'descricao' => $descricao,
                            'descricao_busca' => BuscaSemAcento::normalizar($descricao),
                        ])->values()->all()
                    );
                }

                foreach ($atualizar as $codigo => $descricao) {
                    DB::table('ncms')->where('codigo', $codigo)
                        ->update([
                            'descricao' => $descricao,
                            'descricao_busca' => BuscaSemAcento::normalizar($descricao),
                        ]);
                }

                foreach (array_chunk(array_keys($remover), 500) as $lote) {
                    DB::table('ncms')->whereIn('codigo', $lote)->delete();
                }
            });
        }

        $this->info($prefixo.'Códigos no arquivo: '.count($novos));
        $this->info($prefixo.'Novos inseridos: '.count($inserir));
        $this->info($prefixo.'Descrições atualizadas: '.count($atualizar));
        $this->info($prefixo.'Removidos (saíram da tabela e nenhum produto usa): '.count($remover));

        if ($manterEmUso !== []) {
            $this->warn(
                $prefixo.'Mantidos mesmo fora da tabela nova, porque produtos usam: '
                .implode(', ', array_keys($manterEmUso))
                .'. Edite esses produtos para um NCM vigente e rode o comando de novo.'
            );
        }

        $total = $dryRun
            ? count($atuais) + count($inserir) - count($remover)
            : DB::table('ncms')->count();
        $this->info($prefixo."Total na tabela ncms: {$total}");
        $this->info($prefixo.'Produtos e usuários não foram tocados.');

        return self::SUCCESS;
    }

    /**
     * @return array{0: ?string, 1: list<mixed>}
     */
    private function extrairEntradas(array $dados): array
    {
        // Formato oficial bruto do Siscomex.
        if (isset($dados['Nomenclaturas']) && is_array($dados['Nomenclaturas'])) {
            $origem = trim(
                ($dados['Data_Ultima_Atualizacao_NCM'] ?? '')
                .' '.(isset($dados['Ato']) ? "({$dados['Ato']})" : '')
            );

            $entradas = [];
            foreach ($dados['Nomenclaturas'] as $item) {
                if (! is_array($item) || ! isset($item['Codigo'])) {
                    continue;
                }
                $codigo = str_replace('.', '', (string) $item['Codigo']);
                // A base oficial traz capítulos/posições de 2 a 8 dígitos;
                // produto só usa o código completo de 8 dígitos.
                if (preg_match('/\A\d{8}\z/', $codigo)) {
                    $entradas[] = [
                        'codigo' => $codigo,
                        'descricao' => $item['Descricao'] ?? null,
                    ];
                }
            }

            return [$origem !== '' ? $origem : null, $entradas];
        }

        // Formato filtrado do repositório: lista de {codigo, descricao}.
        return [null, array_values($dados)];
    }
}
