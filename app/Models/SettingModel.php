<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table            = 'settings';
    protected $primaryKey       = 'key';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = ['key', 'value', 'updated_at'];
    protected $useTimestamps     = false;

    public function getSetting(string $key, ?string $default = null): ?string
    {
        $row = $this->find($key);
        return $row ? $row['value'] : $default;
    }

    public function setSetting(string $key, ?string $value): void
    {
        $saved = $this->save([
            'key'        => $key,
            'value'      => $value,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$saved) {
            throw new \RuntimeException('Could not persist application setting: ' . $key);
        }
    }
}
