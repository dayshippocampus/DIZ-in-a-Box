<?php

namespace Storage\DBConnector\backend\controllers;

use App\Models\Domain;
use App\Models\User;
use App\Models\Group;
use Illuminate\Http\Request;
use App\Services\RightService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Storage\DBConnector\backend\models\ConnectionInfo;
use Storage\DBConnector\backend\models\ConnectionRight;
use Storage\DBConnector\backend\models\SavedQueries;
use Illuminate\Support\Facades\Log;

class DBConnectorAPIController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(Request $request)
    {
        $this->middleware(['auth:api', 'parse.token']);
    }

    /**
     * Function gets all the connections the user can use or manage.
     *
     * @param Illuminate\Http\Request $request
     *
     * @return Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // Check whether user is allowed to use the DBConnector tool at all
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            // Get request user and id of user group
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);

            // Get all entries in the joining table that have the user's group id
            $rights = DB::table('group_connection_right')
            ->select('*')
            ->where('group_id', $userGroupId)
            ->get();
            // Find the related connection rights
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            // Sift out manage and query rights separately
            $manageConnections = ConnectionInfo::findMany($connection_rights->where('slug', 'connection.manage')->pluck('connection_id'));
            $queryConnections = ConnectionInfo::findMany($connection_rights->where('slug', 'connection.query')->pluck('connection_id'));

            return response()->json([
                'manage' => $manageConnections,
                'query' => $queryConnections,
            ], 200);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function gets details of a single connection the user can see or manage.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function show(Request $request, ConnectionInfo $connection)
    {
        // Check whether user is allowed to use the DBConnector tool at all
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            $rightService = new RightService();
            // Get request user and id of user group
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);
            // Get all connection rights related to this user
            $rights = DB::table('group_connection_right')
              ->select('*')
              ->where('group_id', $userGroupId)
              ->get();
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            // Make sure user has either manage or query right for this connection
            if (null != $connection_rights->firstWhere('connection_id', $connection->id)) {
                return response()->json($connection, 200);
            }
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function updates details of a single connection the user can manage.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function update(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            $rightService = new RightService();
            // Get request user and id of user group
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);
            // Get all connection rights related to the user
            $rights = DB::table('group_connection_right')
            ->select('*')
            ->where('group_id', $userGroupId)
            ->get();
            // Get all the connection rights
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            // Make sure user has manage right for the requested connection
            if (null != $connection_rights->where('connection_id', $connection->id)->firstWhere('slug', 'connection.manage')) {
                // Set attributes that need no further validation
                $connection->db_name = isset($request->db_name) ? $request->db_name : $connection->db_name;
                $connection->port = isset($request->port) ? $request->port : $connection->port;
                $connection->db_user = isset($request->db_user) ? $request->db_user : $connection->db_user;
                $connection->description = isset($request->description) ? $request->description : $connection->description;

                // If the ip address is supposed to change
                if (isset($request->ip) && $request->ip != $connection->ip) {
                    // Verify validity of ipv4 address
                    if (filter_var($request->ip, FILTER_VALIDATE_IP)) {
                        $connection->ip = $request->ip;
                    } else {
                        return response('IP address is not a valid IPv4 address.', 422);
                    }
                }

                // See if user wants to change the password
                if (isset($request->newPassword)) {
                    $connection->db_password = Crypt::encrypt($request->newPassword, false);
                }
                $connection->save();

                return response()->json(['connection' => $connection->fresh()], 200);
            }

            return response('This action is unauthorized.', 403);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function deletes a connection the user can manage.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    
public function delete(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            $rightService = new RightService();
            // Get request user and id of user group
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);
            // Get all connection rights related to the user
            $rights = DB::table('group_connection_right')
              ->select('*')
              ->where('group_id', $userGroupId)
              ->get();
            // Get all the connection rights
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            // Make sure user has manage right for the requested connection
            if (null != $connection_rights->where('connection_id', $connection->id)->firstWhere('slug', 'connection.manage')) {
                // Delete connection model
                $connection->delete();
                // Return success message without content
                return response('Connection deleted.', 204);
            }
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function creates a new connection and grants all rights to the creator.
     *
     * @param Illuminate\Http\Request $request
     *
     * @return Illuminate\Http\Response
     */
    public function store(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            // Create new model instance for connection information
            $connection = new ConnectionInfo();

            // Ensure entered ip address is a valid ipv4 address
            if (filter_var($request->ip, FILTER_VALIDATE_IP)) {
                $connection->ip = $request->ip;
            } else {
                return response('IP address is not a valid IPv4 address.', 422);
            }

            // Set model attributes
            $connection->port = $request->port;
            $connection->db_name = $request->db_name;
            $connection->db_user = $request->db_user;
            $connection->db_password = Crypt::encryptString($request->password);
            $connection->description = $request->description;
            $connection->save();

            // Create rights for connection and grant them to the requesting user
            $rightService = new RightService();
            $customRights = $rightService->getCustomModuleRights('DBConnector');
            $userGroupId = $rightService->getUserGroupId($request->user());

            // For every custom right
            foreach ($customRights->rights as $customRight) {
                // Create a replica of the right for the connection_rights table
                $connectionRight = new ConnectionRight();
                $connectionRight->connection_id = $connection->id;
                $connectionRight->domain_id = $request->user()->activeDomain->id;
                $connectionRight->name = $customRight->name;
                $connectionRight->slug = $customRight->slug;
                $connectionRight->description = $customRight->description;
                $connectionRight->created_at = Carbon::now();
                $connectionRight->updated_at = Carbon::now();
                $connectionRight->save();
                // Create connection between user group and connection right by manually inserting into joining table
                DB::insert('insert into group_connection_right(connection_right_id, group_id) values (?, ?)', [$connectionRight->id, $userGroupId]);
            }

            return response()->json(['connection' => $connection], 201);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function sends a query to a connected database and handles the result.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function query(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        $queryRight = $moduleRights->firstWhere('slug', 'connection.query');
        if ($rightService->checkUserRights($useRight)) {
            $rightService = new RightService();
            // Get request user and id of user group
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);
            // Get all connection rights related to the user
            $rights = DB::table('group_connection_right')
            ->select('*')
            ->where('group_id', $userGroupId)
            ->get();
            // Get all the connection rights
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            // Make sure user has query right for the requested connection
            if (null != $connection_rights->where('connection_id', $connection->id)->whereIn('slug', ['connection.query', 'connection.manage'])->first()) {
                // TODO: Validate query
                if (isset($request['query'])) {
                    $connector = new Connector($connection);
                    try {
                        if (true == $connector->connect()) {
                            // Update last_accessed attribute on the connection
                            $connection->last_accessed = Carbon::now();
                            $connection->save();
                            $result = $connector->query($request['query']);

                            return response()->json($result, 200);
                        }

                        return response('Failed to connect to database.', 500);
                    } catch (Exception $e) {
                        return response()->json($e->getMessage(), 500);
                    }
                } else {
                    return response('No query specified.', 422);
                }
            }
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function sends a query to a connected database and converts the result into a csv file.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function csvResult(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            $connector = new Connector($connection);
            if (true == $connector->connect()) {
                // Execute query
                $result = $connector->query($request['query']);
                $filename = 'result' . uniqid() . '.csv';
                $path = 'app/files/' . $filename;
                Storage::put($path, '');
                $fp = fopen(storage_path($path), 'w');

                // Loop through file pointer and a line
                foreach ($result as $fields) {
                    if ('array' == gettype($fields)) {
                        fputcsv($fp, $fields);
                    } else {
                        fwrite($fp, $fields);
                    }
                }

                return response()->download(storage_path($path))->deleteFileAfterSend(true);
            }

            return response('Failed to connect to database.', 500);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function gets the tables and their respective columns from a connected database.
     *
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function getTablesAndColumns(ConnectionInfo $connection)
    {
        try {
            $connector = new Connector($connection);
            if (true == $connector->connect()) {
                // Get all the tables in the schema
                // SELECT table_name FROM information_schema.tables where table_type = 'BASE TABLE' and table_schema = 'public' ORDER BY table_name;
                $query = "SELECT table_name FROM information_schema.tables where table_type = 'BASE TABLE' and table_schema = 'public' ORDER BY table_name;";
                $tables = $connector->query($query);
                $columns = [];
                if (false != $tables) {
                    // Get all columns for each existing table
                    foreach ($tables as $tableName) {
                        if (true == $connector->connect()) {
                            $columns[$tableName['table_name']] = $connector->query('SELECT column_name FROM information_schema.columns WHERE table_name = \'' . $tableName['table_name'] . '\';');
                            $columns[$tableName['table_name']] = $columns[$tableName['table_name']];
                        } else {
                            return response('Failed to get tables and columns of connected database.', 500);
                        }
                    }

                    return response()->json($columns);
                }

                return response('Failed to connect to database.', 500);
            }

            return response('Failed to connect to database.', 500);
        } catch (Exception $e) {
            return response()->json($e->getMessage(), 500);
        }
    }

    /**
     * Function grants connection rights.
     *
     * @param Illuminate\Http\Request
     * @param App\Models\DBConnector\ConnectionInfo  $connection
     * @param App\Models\DBConnector\ConnectionRight $connectionRight
     *
     * @return Illuminate\Http\Response
     */
    public function grantConnectionRights(Request $request, ConnectionInfo $connection, ConnectionRight $connectionRight)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            // Create rights for connection and grant them to the requesting user
            $rightService = new RightService();

            if (isset($request['users'])) {
                $userIds = collect($request['users'])->pluck('id');
                //$user = $rightService->getUserById($userId);
                $user = User::findOrFail($userId);
                foreach ($userIds as $userId) {
                    $user = $rightService->getUserById($userId);
                    // Get user group ids for each user
                    $groupId = $rightService->getUserGroupId($user);
                    if (DB::table('group_connection_right')->select('*')->where('group_id', $groupId)->where('connection_right_id', $connectionRight->id)->get()->isEmpty()) {
                        // Create connection between user group and connection right by manually inserting into joining table
                        DB::insert('insert into group_connection_right(connection_right_id, group_id) values (?, ?)', [$connectionRight->id, $groupId]);
                    }
                }
            }

            return response()->json(['connection' => $connection], 200);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function revokes connection rights.
     *
     * @param Illuminate\Http\Request
     * @param App\Models\DBConnector\ConnectionInfo  $connection
     * @param App\Models\DBConnector\ConnectionRight $connectionRight
     *
     * @return Illuminate\Http\Response
     */
    public function revokeConnectionRights(Request $request, ConnectionInfo $connection, ConnectionRight $connectionRight)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if ($rightService->checkUserRights($useRight)) {
            // Create rights for connection and grant them to the requesting user
            $rightService = new RightService();

            if (isset($request['users'])) {
                $userIds = collect($request['users'])->pluck('id');

                foreach ($userIds as $userId) {
                    //$user = $rightService->getUserById($userId);
                    $user = User::findOrFail($userId);
                    // Get user group ids for each user
                    $groupId = $rightService->getUserGroupId($user);
                    if (DB::table('group_connection_right')->select('*')->where('group_id', $groupId)->where('connection_right_id', $connectionRight->id)->get()->isNotEmpty()) {
                        // Delete entry from joining table
                        DB::table('group_connection_right')->where('connection_right_id', $connectionRight->id)->where('group_id', $groupId)->delete();
                    }
                }
            }

            return response()->json(['connection' => $connection], 200);
        }

        return response('This action is unauthorized.', 403);
    }

    /**
     * Function gets all users that hold the 'use' right for the source connector module in the active domain of the user.
     *
     * @param Illuminate\Http\Request
     *
     * @return Illuminate\Http\Response
     */
    public function getConnectorUsers(Request $request)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        $useRightHolders = collect();
        $domainId = $request->user()->activeDomain->id;
        // Get domain users
        $domain = Domain::findOrFail($domainId);
        $users = $domain->users();
        foreach ($users as $user) {
            if ($rightService->checkUserRights($useRight, $user)) {
                $useRightHolders = $useRightHolders->push($user);
            }
        }

        return response()->json(['connectorUsers' => $useRightHolders]);
    }

    /**
     * Function gets all users that hold the connection.manage right for a specific connection.
     *
     * @param Illuminate\Http\Request
     * @param App\Models\DBConnector\ConnectionInfo  $connection
     * @param App\Models\DBConnector\ConnectionRight $connectionRight
     *
     * @return Illuminate\Http\Response
     */
    public function getConnectionRightHolders(Request $request, ConnectionInfo $connection, ConnectionRight $connectionRight)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        $rights = ConnectionRight::where('connection_id', $connection->id)->where('domain_id', $request->user()->activeDomain->id)->get();
        $rightHolders = collect();
        $domainId = $request->user()->activeDomain->id;
        // Get domain users
        $domain = Domain::findOrFail($domainId);
        $users = $domain->users();
        $connection_group_rights = DB::table('group_connection_right')->get();
        foreach ($users as $user) {
            $userGroupId = $rightService->getUserGroupId($user);
            if ($connection_group_rights->where('connection_right_id', $rights->firstWhere('slug', $connectionRight->slug)->id)->firstWhere('group_id', $userGroupId)) {
                $rightHolders = $rightHolders->push($user);
            }
        }

        return response()->json(['rightHolders' => $rightHolders]);
    }

    /**
     * Function gets all rights for a conneciton.
     *
     * @param Illuminate\Http\Request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function getConnectionRights(Request $request, ConnectionInfo $connection)
    {
        $rights = ConnectionRight::where('connection_id', $connection->id)->where('domain_id', $request->user()->activeDomain->id)->get();

        return response()->json(['rights' => $rights]);
    }

    /**
     * Function manages connection rights.
     *
     * @param Illuminate\Http\Request
     * @param App\Models\DBConnector\ConnectionInfo  $connection
     * @param App\Models\DBConnector\ConnectionRight $connectionRight
     *
     * @return Illuminate\Http\Response
     */
    public function manageConnectionRights(Request $request, ConnectionInfo $connection, ConnectionRight $connectionRight)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        if (isset($request['users'])) {
            if ($rightService->checkUserRights($useRight)) {
                $rightService = new RightService();
                // Get request user and id of user group
                $user = $request->user();
                $userGroupId = $rightService->getUserGroupId($user);
                // Get all connection rights related to the user
                $rights = DB::table('group_connection_right')
                 ->select('*')
                 ->where('group_id', $userGroupId)
                 ->get();
                // Get all the connection rights
                $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
                // Make sure user has query right for the requested connection
                if (null != $connection_rights->where('connection_id', $connection->id)->firstWhere('slug', 'connection.manage')) {
                    $rightHolders = $rights = DB::table('group_connection_right')->select('group_id')->where('connection_right_id', $connectionRight->id)->get();
                    $userIds = collect($request['users'])->pluck('id');
                    // Grant right to users who do not have it
                    foreach ($userIds as $userId) {
                        //$user = $rightService->getUserById($userId);
                        $user = User::findOrFail($userId);
                        // Get user group ids for each user
                        $groupId = $rightService->getUserGroupId($user);
                        if (DB::table('group_connection_right')->select('*')->where('group_id', $groupId)->where('connection_right_id', $connectionRight->id)->get()->isEmpty()) {
                            // Create connection between user group and connection right by manually inserting into joining table
                            DB::insert('insert into group_connection_right(connection_right_id, group_id) values (?, ?)', [$connectionRight->id, $groupId]);
                        }
                    }
                    // Revoke right from users
                    foreach ($rightHolders as $rightHolder) {
                        //$user = $rightService->getUserByGroupId($rightHolder->group_id);
                        $userGroup = Group::find($rightHolder->group_id);
                        $user = $userGroup->users()->first();
                        $requestUsers = collect($request['users'])->pluck('id');
                        if (!$requestUsers->contains($user->id)) {
                            if (DB::table('group_connection_right')->select('*')->where('group_id', $rightHolder->group_id)->where('connection_right_id', $connectionRight->id)->get()->isNotEmpty()) {
                                // Delete entry from joining table
                                DB::table('group_connection_right')->where('connection_right_id', $connectionRight->id)->where('group_id', $rightHolder->group_id)->delete();
                            }
                        }
                    }

                    return response()->json(['connection' => $connection], 200);
                }
            }

            return response('This action is unauthorized.', 403);
        }
    }

    /**
     * Function gets all saved Queries for a Database
     * 
     * @param Illuminate\Http\Request
     * 
     * @return Illuminate\Http\Response
     */
    public function getSavedQueries(Request $request, $database)
    {
        $saved_queries = DB::table('saved_queries')
            ->select('*')
            ->where('database', $database)
            ->get();
        return response()->json($saved_queries, 200);
    }

    /**
     * Function saves a Query for later use
     * 
     * @param Illuminate\Http\Request
     * 
     * @return Illuminate\Http\Response
     */
    public function saveQuery(Request $request, $database)
    {
        $name = $request->input('name');
        $query = $request->input('query');
        $is_favorite = $request->input('is_favorite');
        $time = Carbon::now();
        DB::table('saved_queries')->insert([
            'created_at' => $time,
            'updated_at' => $time,
            'is_favorite' => $is_favorite,
            'database' => $database,
            'name' => $name,
            'query' => $query
        ]);
        return response()->json('Success', 200);
    }

    public function deleteSavedQuery($id)
    {
        // hapus query yang disimpan
        $query = SavedQuery::findOrFail($id);
        $query->delete();

        return response()->json([
            'message' => 'Gespeicherte Abfrage gelöscht.',
        ]);
    }
/**
 * Function deletes a saved Query
 *
 * @param Illuminate\Http\Request
 *
 * @return Illuminate\Http\Response
 */
public function deleteQuery(Request $request, $id)
{
    $response = DB::table('saved_queries')
        ->where('id', $id)
        ->delete();
    return response()->json($response, 200);
}


    /**
     * Function updates the favorite column of a saved Query
     * 
     * @param Illuminate\Http\Request
     * 
     * @return Illuminate\Http\Response
     */
    public function updateFavorite(Request $request, $id)
    {
        $new_state = $request->input('new_state');
        $response = DB::table('saved_queries')
            ->where('id', $id)
            ->update(['is_favorite' => $new_state]);
        return response()->json($response, 200);
    }

    /**
     * Function builds and executes a SQL query from a structured JSON object.
     *
     * @param Illuminate\Http\Request               $request
     * @param App\Models\DBConnector\ConnectionInfo $connection
     *
     * @return Illuminate\Http\Response
     */
    public function createQuery(Request $request, ConnectionInfo $connection)
    {
        $rightService = new RightService();
        $moduleRights = $rightService->getModuleRights('DBConnector');
        $useRight = $moduleRights->firstWhere('slug', 'use');
        $queryRight = $moduleRights->firstWhere('slug', 'connection.query');
        if ($rightService->checkUserRights($useRight)) {
            $user = $request->user();
            $userGroupId = $rightService->getUserGroupId($user);
            $rights = DB::table('group_connection_right')
                ->select('*')
                ->where('group_id', $userGroupId)
                ->get();
            $connection_rights = ConnectionRight::findMany($rights->pluck('connection_right_id'));
            if (null != $connection_rights->where('connection_id', $connection->id)->whereIn('slug', ['connection.query', 'connection.manage'])->first()) {
                $input = $request->all();

                Log::info('Request: ', $input);

                // --- Check for Mistakes ---
                if (empty($input['select']) || !is_array($input['select']) || count($input['select']) === 0) {
                    return response()->json(['error' => 'SELECT statement is missing or empty. Please specify at least one column.'], 422);
                }
                if (empty($input['from']) || !is_array($input['from']) || count($input['from']) === 0) {
                    return response()->json(['error' => 'FROM statement is missing or empty. Please specify at least one table.'], 422);
                }
                if (!empty($input['having']) && (empty($input['aggregate']) || empty($input['aggregate']['type']))) {
                    return response()->json(['error' => 'HAVING clause requires an aggregate function.'], 422);
                }
                if (!empty($input['order']) && (empty($input['order']['selection']) || empty($input['order']['direction']))) {
                    return response()->json(['error' => 'ORDER BY clause is incomplete.'], 422);
                }
                if (!empty($input['where']) && empty($input['where']['operator'])) {
                    return response()->json(['error' => 'WHERE clause is missing an operator.'], 422);
                }

                // --- Build SELECT ---
                $selectParts = [];
                if (!empty($input['select'])) {
                    foreach ($input['select'] as $item) {
                        if (is_array($item)) {
                            foreach ($item as $table => $columns) {
                                foreach ($columns as $column) {
                                    $selectParts[] = "\"$table\".\"$column\"";
                            }
                        }
                    }
                }

                // --- Aggregate ---
                if (!empty($input['aggregate']) && !empty($input['aggregate']['type']) && !empty($input['aggregate']['selection'])) {
                    $agg = $input['aggregate'];
                    $aggCol = "\"{$agg['selection']['table']}\".\"{$agg['selection']['column']}\"";
                    $selectParts[] = strtoupper($agg['type']) . "($aggCol) as \"{$agg['type']}_{$agg['selection']['column']}\"";
                }

                $select = count($selectParts) ? implode(', ', $selectParts) : '*';

                // --- FROM ---
                $from = '';
                if (!empty($input['from'])) {
                    $fromTables = array_map(function($tbl) {
                        return "\"$tbl\"";
                    }, $input['from']);
                    $from = implode(', ', $fromTables);
                }

                // --- WHERE ---
                $where = '';
                $bindings = [];
                if (!empty($input['where']) && !empty($input['where']['operator'])) {
                    $op = $input['where']['operator'];
                    $op1 = $input['where']['operand1'];
                    $left = "\"{$op1['table']}\".\"{$op1['column']}\"";
                    if (!empty($input['where']['operand2'])) {
                        $op2 = $input['where']['operand2'];
                        $right = "\"{$op2['table']}\".\"{$op2['column']}\"";
                        $where = "WHERE $left $op $right";
                    } elseif (isset($input['where']['value'])) {
                        $val = $input['where']['value'];
                        if (is_numeric($val)) {
                            $val = $val + 0; // convert string to integer or float, if value is a number
                        }
                        $where = "WHERE $left $op ?";
                        $bindings[] = $val;
                    }
                }

                // --- GROUP BY ---
                $group = '';
                if (!empty($input['group']) && !empty($input['group']['table']) && !empty($input['group']['column'])) {
                    $group = "GROUP BY \"{$input['group']['table']}\".\"{$input['group']['column']}\"";
                }

                // --- HAVING ---
                $having = '';
                if (!empty($input['having']) && !empty($input['having']['operator']) && isset($input['having']['value'])) {
                    $agg = $input['aggregate'];
                    $aggCol = "\"{$agg['selection']['table']}\".\"{$agg['selection']['column']}\"";
                    $aggExpr = strtoupper($agg['type']) . "($aggCol)";
                    $having = "HAVING $aggExpr {$input['having']['operator']} ?";
                    $bindings[] = ($input['having']['value'] + 0); //force convert to integer or float (just to make sure)
                }

                // --- ORDER BY ---
                $order = '';
                if (!empty($input['order']) && !empty($input['order']['selection']) && !empty($input['order']['direction'])) {
                    $sel = $input['order']['selection'];
                    $order = "ORDER BY \"{$sel['table']}\".\"{$sel['column']}\" {$input['order']['direction']}";
                }

                // --- Build final SQL ---
                $sql = "SELECT $select FROM $from";
                if ($where) $sql .= " $where";
                if ($group) $sql .= " $group";
                if ($having) $sql .= " $having";
                if ($order) $sql .= " $order";

        Log::info('SQL-Query to be executed: ' . $sql . ' | Bindings: ' . json_encode($bindings));

        // ---- Execute Query ----
try {
    $connector = new Connector($connection);

    if ($connector->connect() === true) {
        // Passe die query-Methode an, damit sie Bindings unterstützt
        $result = $connector->query($sql, $bindings);

        return response()->json($result, 200);
    }

    return response('Failed to connect to database.', 500);
} catch (\Exception $e) {
    return response()->json($e->getMessage(), 500);
}

}   // tutup if (null != $connection_rights...)  [line ~709]
}   // tutup if ($rightService->checkUserRights...) [line ~701]
return response('This action is unauthorized.', 403);
}   // tutup METHOD (query/execute tadi)
}
/**
 * Delete a saved query.
 */
public function destroy($id)
{
    $query = SavedQueries::findOrFail($id);
    $query->delete();

    return response()->json([
        'message' => 'Saved query deleted',
    ]);
}
}
