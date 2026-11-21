<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Role super admin
    |--------------------------------------------------------------------------
    |
    | User dengan role ini selalu lolos semua pengecekan permission (route & menu),
    | agar admin tidak pernah terkunci dari halaman Permissions.
    |
    */

    'super_admin_role' => env('RBAC_SUPER_ADMIN_ROLE', 'superadmin'),

];
