<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGameInstanceRequest extends FormRequest
{
    // Espelha as chaves de `src/components/iconMap.js` no frontend.
    public const ICON_KEYS = [
        'sparkles', 'heart', 'heart-handshake', 'star', 'gift', 'party-popper', 'balloon', 'cake',
        'crown', 'trophy', 'medal', 'gamepad-2', 'music', 'camera', 'flower-2', 'gem', 'sun', 'moon',
        'rainbow', 'thumbs-up', 'clock', 'timer', 'crosshair',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_game_id' => ['required', 'integer', 'exists:user_games,id'],
            'title' => ['required', 'string', 'max:255'],
            'config' => ['nullable', 'array'],
            'config.theme' => ['nullable', 'string', 'max:50'],
            'config.primary_color' => ['nullable', 'string', 'max:20'],
            'config.icon_color' => ['nullable', 'string', 'max:20'],
            'config.festive_theme' => ['nullable', 'string', Rule::in(['natal', 'ano-novo', 'pascoa', 'carnaval'])],
            'config.background_url' => ['nullable', 'string', 'max:2048'],
            'config.logo_url' => ['nullable', 'string', 'max:2048'],
            'config.icon' => ['nullable', 'string', Rule::in(self::ICON_KEYS)],
            'config.headline' => ['nullable', 'string', 'max:255'],
            'config.subtitle' => ['nullable', 'string', 'max:255'],
            'config.start_button_text' => ['nullable', 'string', 'max:100'],
            'config.start_hint' => ['nullable', 'string', 'max:255'],
            'config.timer_seconds' => ['nullable', 'integer', 'min:0'],
            'config.points_per_question' => ['nullable', 'integer', 'min:1'],
            'config.win_threshold' => ['nullable', 'integer', 'min:0', 'max:100'],
            'config.win_message' => ['nullable', 'string', 'max:255'],
            'config.lose_message' => ['nullable', 'string', 'max:255'],
            'config.neutral_message' => ['nullable', 'string', 'max:255'],
            'config.sound_enabled' => ['nullable', 'boolean'],
            'config.typography' => ['nullable', 'array'],
            'config.typography.title_font' => ['nullable', 'string', 'max:60', 'regex:/^[\pL\d \-]+$/u'],
            'config.typography.title_weight' => ['nullable', 'integer', 'between:100,900'],
            'config.typography.title_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'config.typography.title_size' => ['nullable', 'integer', 'between:50,250'],
            'config.typography.title_spacing' => ['nullable', 'numeric', 'between:-0.1,0.5'],
            'config.typography.text_font' => ['nullable', 'string', 'max:60', 'regex:/^[\pL\d \-]+$/u'],
            'config.typography.text_weight' => ['nullable', 'integer', 'between:100,900'],
            'config.typography.text_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'config.typography.text_spacing' => ['nullable', 'numeric', 'between:-0.1,0.5'],
            'config.capture_leads' => ['nullable', 'boolean'],
            'config.questions' => ['nullable', 'array'],
            'config.questions.*.id' => ['nullable', 'string'],
            'config.questions.*.text' => ['required', 'string', 'max:500'],
            'config.questions.*.image_url' => ['nullable', 'string', 'max:2048'],
            'config.questions.*.options' => ['required', 'array', 'min:2'],
            'config.questions.*.options.*' => ['required', 'string', 'max:255'],
            'config.questions.*.correct_index' => ['required', 'integer', 'min:0'],
            'config.statements' => ['nullable', 'array'],
            'config.statements.*.id' => ['nullable', 'string'],
            'config.statements.*.text' => ['required', 'string', 'max:500'],
            'config.statements.*.image_url' => ['nullable', 'string', 'max:2048'],
            'config.statements.*.correct_answer' => ['required', 'boolean'],
            'config.words' => ['nullable', 'array'],
            'config.words.*.id' => ['nullable', 'string'],
            'config.words.*.word' => ['required', 'string', 'max:255'],
            'config.words.*.hint' => ['nullable', 'string', 'max:500'],
            'config.words.*.image_url' => ['nullable', 'string', 'max:2048'],
            'config.cards' => ['nullable', 'array'],
            'config.cards.*.id' => ['nullable', 'string'],
            'config.cards.*.image_url' => ['required', 'string', 'max:2048'],
            'config.songs' => ['nullable', 'array'],
            'config.songs.*.id' => ['nullable', 'string'],
            'config.songs.*.title' => ['required', 'string', 'max:255'],
            'config.songs.*.artist' => ['nullable', 'string', 'max:255'],
            'config.songs.*.genre' => ['nullable', 'string', 'max:50'],
            'config.songs.*.audio_url' => ['required', 'string', 'max:2048'],
            'config.songs.*.lyrics' => ['nullable', 'string', 'max:50000'],
            'config.songs.*.color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'config.songs.*.offset' => ['nullable', 'numeric', 'between:-10,10'],
            'config.zone' => ['nullable', 'array'],
            'config.zone.lives' => ['nullable', 'integer', 'between:1,5'],
            'config.zone.speed' => ['nullable', 'numeric', 'between:0.5,2'],
            'config.mimica' => ['nullable', 'array'],
            'config.mimica.turn_seconds' => ['nullable', 'integer', Rule::in([30, 45, 60, 90, 120])],
            'config.mimica.words' => ['nullable', 'array', 'max:300'],
            'config.mimica.challenges' => ['nullable', 'array', 'max:50'],
            'config.mimica.challenges.*' => ['nullable', 'string', 'max:160'],
            'config.mimica.modes' => ['nullable', 'array', 'max:4'],
            'config.mimica.modes.*' => ['string', Rule::in(['mimica', 'som', 'desenho', 'sussurro'])],
            'config.mimica.avatars' => ['nullable', 'array', 'max:12'],
            'config.mimica.avatars.*' => ['nullable', 'string', 'max:2048'],
            // aceita texto simples (config antiga) ou { word, category, difficulty }
            'config.mimica.words.*' => ['nullable'],
            'config.mimica.words.*.word' => ['nullable', 'string', 'max:120'],
            'config.mimica.words.*.category' => ['nullable', 'string', 'max:40'],
            'config.mimica.words.*.difficulty' => ['nullable', 'integer', 'between:1,3'],
            'config.fruit' => ['nullable', 'array'],
            'config.fruit.duration' => ['nullable', 'integer', Rule::in([30, 45, 60, 90])],
            'config.fruit.bombs' => ['nullable', 'string', Rule::in(['off', 'penalty', 'end'])],
            'config.fruit.speed' => ['nullable', 'numeric', 'between:0.5,2'],
            'config.timing' => ['nullable', 'array'],
            'config.timing.min_seconds' => ['nullable', 'numeric', 'between:0.1,5'],
            'config.timing.max_seconds' => ['nullable', 'numeric', 'between:0.1,5'],
            'config.timing.hide_clock' => ['nullable', 'boolean'],
            'config.timing.hide_after' => ['nullable', 'numeric', 'between:0,5'],
            'config.prizes' => ['nullable', 'array'],
            'config.prizes.*.id' => ['nullable', 'string'],
            'config.prizes.*.label' => ['required', 'string', 'max:60'],
            'config.prizes.*.weight' => ['nullable', 'integer', 'min:1', 'max:100'],
            'config.prizes.*.color' => ['nullable', 'string', 'max:20'],
            'config.prizes.*.outcome_type' => ['nullable', 'string', Rule::in(['positive', 'negative', 'neutral'])],
            'config.prizes.*.message' => ['nullable', 'string', 'max:255'],
        ];
    }
}
