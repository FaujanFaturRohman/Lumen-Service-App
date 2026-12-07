<?php
/** @var \Laravel\Lumen\Routing\Router $router */

$router->get('/', function () use ($router) {
    return $router->app->version();
});

// Authentication (tanpa token)
$router->group(['prefix' => 'auth'], function () use ($router) {
    $router->post('/register', 'AuthController@register');
    $router->post('/login', 'AuthController@login');
});

// Endpoint publik (tanpa login) untuk role reader
$router->group(['prefix' => 'public'], function () use ($router) {
    $router->get('/orders', 'Public\OrdersController@index');
    $router->get('/orders/{id}', 'Public\OrdersController@show');
    $router->post('/orders', 'Public\OrdersController@create');
    $router->get('/orders/image/{imageName}', 'Public\OrdersController@image');
});

// Profile publik: lihat profile dan image (tanpa login)
$router->get('/profile/{userId}', 'ProfilesController@show');
$router->get('/profile/image/{imageName}', 'ProfilesController@image');

// Semua route di bawah ini wajib login (header Authorization: Bearer <token>)
$router->group(['middleware' => 'auth'], function () use ($router) {
    $router->delete('/auth/logout', 'AuthController@logout');

    // Komentar pada order
    $router->get('/orders/{id}/comments', 'CommentsController@index');
    $router->post('/orders/{id}/comments', 'CommentsController@store');

    // Profile user yang login
    $router->get('/profile', 'ProfileController@show');
    $router->put('/profile', 'ProfileController@update');

    // Upload media
    $router->post('/profiles', 'ProfilesController@store');
    $router->post('/orders/{id}/image', 'OrdersController@uploadImage');

    foreach ([
        'categories' => 'CategoriesController',
        'products' => 'ProductsController',
        'customers' => 'CustomersController',
        'orders' => 'OrdersController',
        'users' => 'UsersController',
    ] as $path => $controller) {
        $router->get("/$path", "$controller@index");
        $router->get("/$path/{id}", "$controller@show");
        $router->post("/$path", "$controller@store");
        $router->put("/$path/{id}", "$controller@update");
        $router->delete("/$path/{id}", "$controller@destroy");
    }
});