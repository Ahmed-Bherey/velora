<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Restaurant Reservation Platform API",
 *     description="Enterprise-grade multi-restaurant table reservation API. Compatible with Angular frontend and Flutter mobile apps.",
 *     @OA\Contact(email="dev@restaurant.com"),
 *     @OA\License(name="MIT")
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="API Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="token",
 *     description="Laravel Sanctum bearer token. Obtain via /api/v1/auth/login"
 * )
 *
 * @OA\Tag(name="Authentication",   description="Register, login, profile, password management")
 * @OA\Tag(name="Restaurants",      description="Restaurant CRUD, search, filtering")
 * @OA\Tag(name="Branches",         description="Restaurant branch management")
 * @OA\Tag(name="Halls",            description="Hall management within branches")
 * @OA\Tag(name="Tables",           description="Table CRUD and visual layout management")
 * @OA\Tag(name="Availability",     description="Check table availability and time slots")
 * @OA\Tag(name="Reservations",     description="Create, confirm, cancel, check-in reservations")
 * @OA\Tag(name="Reviews",          description="Customer restaurant reviews")
 * @OA\Tag(name="Favorites",        description="Customer favorite restaurants")
 * @OA\Tag(name="Notifications",    description="User notification management")
 * @OA\Tag(name="Admin",            description="Admin dashboard and statistics")
 *
 * @OA\Schema(
 *     schema="SuccessResponse",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string"),
 *     @OA\Property(property="data", type="object")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string"),
 *     @OA\Property(property="errors", type="object")
 * )
 *
 * @OA\Schema(
 *     schema="PaginationMeta",
 *     @OA\Property(property="current_page", type="integer"),
 *     @OA\Property(property="last_page",    type="integer"),
 *     @OA\Property(property="per_page",     type="integer"),
 *     @OA\Property(property="total",        type="integer"),
 *     @OA\Property(property="from",         type="integer"),
 *     @OA\Property(property="to",           type="integer")
 * )
 */
abstract class Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;
    use \Illuminate\Foundation\Validation\ValidatesRequests;
}
