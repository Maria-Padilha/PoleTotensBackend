<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class KaraokeSong extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'artist',
        'genre',
        'audio_url',
        'lyrics',
        'offset',
        'color',
    ];

    protected function casts(): array
    {
        return ['offset' => 'float'];
    }

    // Guarda/atualiza no catálogo as músicas de um evento. A chave é o áudio: a mesma
    // música em outro evento atualiza a entrada (com a última sincronização) em vez de duplicar.
    public static function syncFromConfig(int $userId, ?array $songs): void
    {
        foreach ($songs ?? [] as $song) {
            if (empty($song['audio_url']) || empty($song['title'])) {
                continue;
            }

            static::updateOrCreate(
                ['user_id' => $userId, 'audio_url' => $song['audio_url']],
                [
                    'title' => $song['title'],
                    'artist' => $song['artist'] ?? null,
                    'genre' => $song['genre'] ?? null,
                    'lyrics' => $song['lyrics'] ?? null,
                    'offset' => $song['offset'] ?? 0,
                    'color' => $song['color'] ?? null,
                ],
            );
        }
    }

    // Importa pra biblioteca as músicas que já estão em jogos de karaokê existentes, sem mexer
    // nas que já estão na biblioteca (a entrada editada ali vale mais que a cópia do jogo).
    // Admin importa de todos os eventos; os demais, só dos próprios. Devolve [encontradas, novas].
    public static function importFromInstances(User $user): array
    {
        $query = DB::table('game_instances')
            ->join('event_totem', 'event_totem.id', '=', 'game_instances.event_totem_id')
            ->join('events', 'events.id', '=', 'event_totem.event_id')
            ->orderBy('game_instances.updated_at');

        if (! $user->isAdmin()) {
            $query->where('events.user_id', $user->id);
        }

        $found = 0;
        $created = 0;
        $seen = [];

        foreach ($query->pluck('game_instances.config') as $raw) {
            $config = json_decode($raw ?? '', true);

            foreach (is_array($config) ? ($config['songs'] ?? []) : [] as $song) {
                if (empty($song['audio_url']) || empty($song['title'])) {
                    continue;
                }

                // a mesma música em vários eventos conta uma vez; a última edição vence
                $seen[$song['audio_url']] = $song;
            }
        }

        foreach ($seen as $audioUrl => $song) {
            $found++;

            $entry = static::firstOrCreate(
                ['user_id' => $user->id, 'audio_url' => $audioUrl],
                [
                    'title' => $song['title'],
                    'artist' => $song['artist'] ?? null,
                    'genre' => $song['genre'] ?? null,
                    'lyrics' => $song['lyrics'] ?? null,
                    'offset' => $song['offset'] ?? 0,
                    'color' => $song['color'] ?? null,
                ],
            );

            if ($entry->wasRecentlyCreated) {
                $created++;
            }
        }

        return [$found, $created];
    }
}
