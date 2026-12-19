import PosOrderComponent from "../../components/admin/posOrders/PosOrderComponent";
import PosOrderListComponent from "../../components/admin/posOrders/PosOrderListComponent";
import PosOrderShowComponent from "../../components/admin/posOrders/PosOrderShowComponent";
import PosOrderShowLedgerComponent from "../../components/admin/posOrders/PosOrderShowLedgerComponent";
import PosOrderCreditShowComponent from "../../components/admin/posOrders/PosOrderCreditShowComponent";
import PosOrderListCustomerComponent from "../../components/admin/posOrders/PosOrderListCustomerComponent";

export default [
    {
        path: "/admin/pos-orders",
        component: PosOrderComponent,
        name: "admin.pos.orders",
        redirect: { name: "admin.pos.orders.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "pos",
            breadcrumb: "pos_orders",
        },
        children: [
            {
                path: "",
                component: PosOrderListComponent,
                name: "admin.pos.orders.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "pos",
                    breadcrumb: "",
                },
            },
            {
                path: "/admin/pos/orders/customers",
                component: PosOrderListCustomerComponent,
                name: "admin.pos.orders.list.customer",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "pos",
                    breadcrumb: "",
                },
            },
            {
                path: "show/:id",
                component: PosOrderShowComponent,
                name: "admin.pos.orders.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "pos",
                    breadcrumb: "view",
                },
            },
            {
                path: "showledger/:id",
                component: PosOrderShowLedgerComponent,
                name: "admin.pos.orders.showledger",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "pos",
                    breadcrumb: "view",
                },
            },
            {
                path: "posshow/:id",
                component: PosOrderCreditShowComponent,
                name: "admin.posCredit.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "pos",
                    breadcrumb: "view",
                },
            },
        ],
    },
];
