<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleManager
{
 public function handle(Request $request, Closure $next, string $role): Response
 {
 if (!auth()->check()) {
 return redirect()->route('login');
 }

 if (auth()->user()->role !== $role) {
 // Redirect ke halaman yang sesuai role masing-masing
 return match(auth()->user()->role) {
 'admin' => redirect()->route('admin.dashboard'),
 'guru' => redirect()->route('guru.home'),
 'ortu' => redirect()->route('wali.home'),
 default => redirect()->route('login'),
 };
 }

 return $next($request);
 }
}
