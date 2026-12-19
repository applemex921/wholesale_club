<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // $this->authorize('view', $order) ব্যবহারের জন্য (app/Policies দেখো)
    use AuthorizesRequests;
}
