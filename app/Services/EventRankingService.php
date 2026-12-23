<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventTotem;
use App\Models\GameInstance;
use App\Models\GamePlay;
use Illuminate\Support\Collection;

// Ranking por nome (sem CPF/lead por enquanto) — reaproveitado pelo registro
// de jogada (posição no momento), pelo totem (tela de ranking) e pelo recap.
class EventRankingService
{
    public static function instanceIdsForEvent(Event $event): Collection
    {
        $eventTotemIds = $event->eventTotems()->pluck('id');

        return GameInstance::whereIn('event_totem_id', $eventTotemIds)->pluck('id');
    }

    public static function instanceIdsForEventTotem(EventTotem $eventTotem): Collection
    {
        return GameInstance::where('event_totem_id', $eventTotem->id)->pluck('id');
    }

    // Uma linha por pessoa (a primeira da lista já ordenada = a melhor, a mais recente se empatar),
    // guardando em 'plays' quantas vezes ela realmente jogou.
    private static function bestPerPlayer(Collection $sorted): Collection
    {
        $counts = $sorted->countBy(fn ($row) => self::normalize($row['name']));

        return $sorted
            ->unique(fn ($row) => self::normalize($row['name']))
            ->map(fn ($row) => $row + ['plays' => $counts[self::normalize($row['name'])]])
            ->values();
    }

    private static function normalize(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    // Soma de pontos por jogador (nomes duplicados/case diferente contam
    // como a mesma pessoa), maior pontuação primeiro.
    public static function overallRanking(Collection $instanceIds): array
    {
        return GamePlay::whereIn('game_instance_id', $instanceIds)
            ->whereNotNull('score')
            ->whereNotNull('player_name')
            ->get()
            ->groupBy(fn (GamePlay $play) => self::normalize($play->player_name))
            ->map(fn (Collection $group) => [
                'name' => $group->first()->player_name,
                'score' => (int) $group->sum('score'),
                'plays' => $group->count(),
            ])
            ->sortByDesc('score')
            ->values()
            ->toArray();
    }

    // Ranking de UM jogo só (uma instância específica) — é isso que aparece
    // depois de jogar e no modo atração por jogo; não soma com outros jogos
    // do mesmo evento.
    public static function rankingForInstance(int $instanceId): array
    {
        return self::overallRanking(collect([$instanceId]));
    }

    // Karaokê: ranking por APRESENTAÇÃO (quem cantou 2x aparece 2x), com a música.
    public static function karaokePerformances(int $instanceId): array
    {
        return GamePlay::where('game_instance_id', $instanceId)
            ->whereNotNull('score')
            ->whereNotNull('player_name')
            ->orderByDesc('score')
            ->orderBy('played_at')
            ->get()
            ->map(fn (GamePlay $play) => [
                'name' => $play->player_name,
                'score' => (int) $play->score,
                'song' => $play->metadata['song'] ?? null,
            ])
            ->values()
            ->toArray();
    }

    // "Acerte o Tempo": a melhor tentativa de cada pessoa, dos mais perto do alvo pros mais longe.
    public static function timingPerformances(int $instanceId, ?int $limit = null): array
    {
        $rows = GamePlay::where('game_instance_id', $instanceId)
            ->whereNotNull('player_name')
            ->get()
            ->filter(fn (GamePlay $play) => isset($play->metadata['diff'], $play->metadata['target'], $play->metadata['stopped']))
            ->map(fn (GamePlay $play) => [
                'id' => $play->id,
                'name' => $play->player_name,
                'target' => (float) $play->metadata['target'],
                'stopped' => (float) $play->metadata['stopped'],
                'diff' => (float) $play->metadata['diff'],
                'score' => (int) $play->score,
                'played_at' => $play->played_at,
            ])
            // empate: o mais recente fica na frente (e é o que sobrevive ao unique abaixo)
            ->sort(fn ($a, $b) => [$a['diff'], $b['played_at']] <=> [$b['diff'], $a['played_at']])
            ->values();
        $rows = self::bestPerPlayer($rows);

        return ($limit ? $rows->take($limit) : $rows)->toArray();
    }

    // "Pare no Alvo": a melhor tentativa de cada pessoa, pelos níveis passados (empate: maior pontuação, depois a mais recente).
    public static function targetPerformances(int $instanceId, ?int $limit = null): array
    {
        $rows = GamePlay::where('game_instance_id', $instanceId)
            ->whereNotNull('player_name')
            ->get()
            ->filter(fn (GamePlay $play) => isset($play->metadata['cleared']))
            ->map(fn (GamePlay $play) => [
                'id' => $play->id,
                'name' => $play->player_name,
                'cleared' => (int) $play->metadata['cleared'],
                'precision' => (int) ($play->metadata['precision'] ?? 0),
                'score' => (int) $play->score,
                'played_at' => $play->played_at,
            ])
            // empate: o mais recente fica na frente (e é o que sobrevive ao unique abaixo)
            ->sort(fn ($a, $b) => [$b['cleared'], $b['score'], $b['played_at']] <=> [$a['cleared'], $a['score'], $a['played_at']])
            ->values();
        $rows = self::bestPerPlayer($rows);

        return ($limit ? $rows->take($limit) : $rows)->toArray();
    }

    public static function positionOf(array $ranking, string $playerName): ?int
    {
        $target = self::normalize($playerName);

        foreach ($ranking as $index => $entry) {
            if (self::normalize($entry['name']) === $target) {
                return $index + 1;
            }
        }

        return null;
    }
}
