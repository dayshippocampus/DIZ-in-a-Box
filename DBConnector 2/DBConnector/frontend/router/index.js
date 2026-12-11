import Create from "./../views/DbConnectorCreateConnection.vue";
import Edit from "./../views/DbConnectorEditConnection.vue";
import Index from "./../views/DbConnectorIndex.vue";
import Query from "./../views/DbConnectorQuery.vue";
import Builder from "./../views/DBConnectorGUI.vue"; 
import Test from "./../views/DbConnectorTest.vue"

export default [
    {
        path: "/tools/dbconnector/index",
        name: "dbconnector_index",
        component: Index,
        meta: {
            title: "Connections",
            isSecured: true,
        },
    },
    {
        path: "/tools/dbconnector/create",
        name: "dbconnector_create",
        component: Create,
        meta: {
            title: "Create Connection",
            isSecured: true,
        },
    },
    {
        path: "/tools/dbconnector/edit/:id",
        name: "dbconnector_edit",
        component: Edit,
        meta: {
            title: "Edit Connection",
            isSecured: true,
        },
    },
    {
        path: "/tools/dbconnector/query/:id",
        name: "dbconnector_query",
        component: Query,
        meta: {
            title: "Query",
            isSecured: true,
        },
    },
    {
        path: "/tools/dbconnector/builder/:id",
        name: "dbconnector_gui",
        component: Builder,
        meta: {
            title: "Builder",
            isSecured: true,
        },
    },
    {
        path: "/tools/dbconnector/test/:id",
        name: "dbconnector_test",
        component: Test,
        meta: {
            title: "Test",
            isSecured: true,
        },
    },
];
