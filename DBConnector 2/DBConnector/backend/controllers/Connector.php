<?php

namespace Storage\DBConnector\backend\controllers;

use PDO;
use Exception;
use Illuminate\Support\Facades\Crypt;
use Storage\DBConnector\backend\models\ConnectionInfo;

class Connector
{
    private ConnectionInfo $connectionInfo;
    private $connection;

    /**
     * Create new instance of the class.
     */
    public function __construct(ConnectionInfo $connectionInfo)
    {
        $this->connectionInfo = $connectionInfo;
    }

    /**
     * Connects to a remote database.
     *
     * @return mixed
     */
    public function connect()
    {
        if (null == $this->connection) {
            try {
                $this->connection = new PDO('pgsql:host= ' . 'db' . ';dbname=' . $this->connectionInfo->db_name, $this->connectionInfo->db_user, Crypt::decrypt($this->connectionInfo->db_password, false));
                // $this->connection = new PDO('pgsql:host= ' . $this->connectionInfo->ip . ';dbname=' . $this->connectionInfo->db_name, $this->connectionInfo->db_user, Crypt::decrypt($this->connectionInfo->db_password, false));
            } catch (Exception $e) {
                return false;
            }

            return true;
        }
    }

    /**
     * Closes connection to a remote database.
     *
     * @return bool
     */
    public function disconnect()
    {
        // Close connection if it is still open
        if (null != $this->connection) {
            $this->connection = null;
        }
    }

    /**
     * Queries the connected database (read only permission).
     *
     * @param string $query
     * @param array $bindings (optional)
     *
     * @return mixed
     */
    public function query($query, $bindings = [])
    {
        try {
            if (!empty($bindings)) {
                $statement = $this->connection->prepare($query);
                if ($statement->execute($bindings)) {
                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);

                    return $result;
                }
                // return driver specific error message
                return [$statement->errorInfo()[2]];
            } else {
                $statement = $this->connection->query($query);
                if (false != $statement) {
                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);

                    return $result;
                }
                // return driver specific error message
                return [$this->connection->errorInfo()[2]];
            }
        } catch (Exception $e) {
            // return exception message
            return [$e->getMessage()];
        }
        // Close connection in any case
        finally {
            $this->connection = null;
        }
    }
}
