<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aviso automático já enviado a uma empresa (evita repetição). */
class CompanyNotification extends Model
{
    public $timestamps = false;

    protected $fillable = ['company_id', 'type', 'ref', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public static function wasSent(int $companyId, string $type, string $ref = ''): bool
    {
        return static::where('company_id', $companyId)
            ->where('type', $type)
            ->where('ref', $ref)
            ->exists();
    }

    /**
     * Registra o aviso; retorna true só na primeira vez (quem chama envia o e-mail).
     */
    public static function claim(int $companyId, string $type, string $ref = ''): bool
    {
        return static::query()->insertOrIgnore([
            'company_id' => $companyId,
            'type'       => $type,
            'ref'        => $ref,
            'sent_at'    => now(),
        ]) === 1;
    }
}
