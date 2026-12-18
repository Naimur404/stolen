<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $table = 'outlets';
    protected $fillable = [
        'outlet_name',
        'address',
        'mobile',
        'details',
        'is_active_courier_gateway',
        'is_active',
        'invoice_logo',
        'use_own_pathao',
        'pathao_store_id',
        'pathao_client_id',
        'pathao_client_secret',
        'pathao_username',
        'pathao_password',
    ];

    // Outlet rows are serialized to the browser (DataTables, select2), so keep secrets out.
    protected $hidden = [
        'pathao_client_secret',
        'pathao_password',
    ];

    protected $casts = [
        'use_own_pathao' => 'boolean',
        'pathao_client_secret' => 'encrypted',
        'pathao_password' => 'encrypted',
    ];

    /**
     * Logo file (under public/uploads) to print on this outlet's invoices:
     * the outlet's own logo, or the global settings logo when it has none.
     */
    public function invoiceLogo(): ?string
    {
        return $this->invoice_logo ?: optional(Settings::first())->logo;
    }

    /**
     * Whether this outlet has its own Pathao merchant account, rather than
     * only its own store on the default account.
     */
    public function hasOwnPathaoCredentials(): bool
    {
        return $this->use_own_pathao
            && filled($this->pathao_client_id)
            && filled($this->pathao_client_secret)
            && filled($this->pathao_username)
            && filled($this->pathao_password);
    }

    public static function userHasoutlet($role, $permissions, $id)
    {
        $hasPermisison = true;

        foreach ($role as $roles) {
            if (($roles->outlet_id == $id && $permissions->id == $roles->user_id)) {

                $hasPermisison = true;
                return $hasPermisison;
            }
        }

    }

    public static function getOutletName($id)
    {
        if ($id != null) {
            return Outlet::find($id)->outlet_name;
        }
        else
            return null;
    }


}


