<?php

Route::get('/tool/connector', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@index');
Route::post('/tool/connector', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@store');
Route::get('/tool/connector/users', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@getConnectorUsers');
Route::get('/tool/connector/{connection}/rights', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@getConnectionRights');
Route::get('/tool/connector/{connection}/right/{connectionRight}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@getConnectionRightHolders');
Route::get('/tool/connector/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@show');
Route::put('/tool/connector/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@update');
Route::delete('/tool/connector/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@delete');
Route::post('/tool/connector/query/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@query');
Route::get('/tool/connector/{connection}/tables', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@getTablesAndColumns');
Route::post('/tool/connector/csv/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@csvResult');
Route::put('/tool/connector/{connection}/manage/{connectionRight}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@manageConnectionRights');
Route::post('/tool/connector/build/{connection}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@createQuery');
Route::put('/tool/connector/queries/{id}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@updateFavorite');
Route::get('/tool/connector/queries/{database}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@getSavedQueries');
Route::post('/tool/connector/queries/{database}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@saveQuery');
Route::delete('/tool/connector/queries/{id}', 'Storage\DBConnector\backend\controllers\DBConnectorAPIController@deleteQuery');
use App\Http\Controllers\SavedQueryController;

Route::get('/saved-queries', [SavedQueryController::class, 'index']);
Route::post('/saved-queries', [SavedQueryController::class, 'store']);
Route::get('/saved-queries/{savedQuery}', [SavedQueryController::class, 'show']);
Route::put('/saved-queries/{savedQuery}', [SavedQueryController::class, 'update']);
Route::delete('/saved-queries/{savedQuery}', [SavedQueryController::class, 'destroy']);
