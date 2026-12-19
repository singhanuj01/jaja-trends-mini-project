import CustomerComponent from "../../components/admin/customers/CustomerComponent";
import CustomerListComponent from "../../components/admin/customers/CustomerListComponent";
import CustomerShowComponent from "../../components/admin/customers/CustomerShowComponent";
import WithdrawShowComponent from "../../components/admin/customers/WithdrawShowComponent";
import WithdrawRequestComponent from "../../components/admin/customers/WithdrawRequestComponent";
import CustomerOrderDetailsComponent from "../../components/admin/customers/CustomerOrderDetailsComponent";

export default [
    {
        path: "/admin/customers",
        component: CustomerComponent,
        name: "admin.customers",
        redirect: { name: "admin.customers.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "customers",
            breadcrumb: "customers",
        },
        children: [
            {
                path: "",
                component: CustomerListComponent,
                name: "admin.customers.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "customers",
                    breadcrumb: "",
                },
            },
            {
                path: "show/:id",
                component: CustomerShowComponent,
                name: "admin.customers.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "customers",
                    breadcrumb: "view",
                },
            },
            {
                path: "withdraw-request",
                component: WithdrawRequestComponent,
                name: "admin.customers.withdraw.request",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "",
                    breadcrumb: "",
                },
            },
            {
                path: "withdraw-show/:id",
                component: WithdrawShowComponent,
                name: "admin.customers.withdraw.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "customers",
                    breadcrumb: "view",
                },
            },
            {
                path: "show/:id/:orderId",
                component: CustomerOrderDetailsComponent,
                name: "admin.customers.order.details",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "customers",
                    breadcrumb: "order_details",
                },
            },
        ],
    },
];
