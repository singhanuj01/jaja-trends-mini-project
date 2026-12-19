import OtherOnlineOrderComponent from "../../components/admin/multi_channel_orders/OtherOnlineOrderComponent";
import OtherOnlineOrderListComponent from "../../components/admin/multi_channel_orders/OtherOnlineOrderListComponent";
import OtherOnlineOrderShowComponent from "../../components/admin/multi_channel_orders/OtherOnlineOrderShowComponent";

export default [
    {
        path: "/admin/other-online-orders",
        component: OtherOnlineOrderComponent,
        name: "admin.multi_channel_orders.orders",
        redirect: { name: "admin.multi_channel_orders.orders.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "",
            breadcrumb: "other_online_orders",
        },
        children: [
            {
                path: "",
                component: OtherOnlineOrderListComponent,
                name: "admin.multi_channel_orders.orders.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "",
                    breadcrumb: "",
                },
            },

            {
                path: "show/:id",
                component: OtherOnlineOrderShowComponent,
                name: "admin.multi_channel_orders.orders.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "",
                    breadcrumb: "view",
                },
            },
        ],
    },
];
