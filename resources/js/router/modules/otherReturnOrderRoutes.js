import OtherReturnOrderComponent from "../../components/admin/other_return_orders/OtherReturnOrderComponent";

import OtherReturnOrderListComponent from "../../components/admin/other_return_orders/OtherReturnOrderListComponent";

import OtherReturnShowComponent from "../../components/admin/other_return_orders/OtherReturnShowComponent";

export default [
    {
        path: "/admin/other-return-orders",
        component: OtherReturnOrderComponent,
        name: "admin.other-return-order",
        redirect: { name: "admin.other-return-order" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "",
            breadcrumb: "other_return_orders",
        },
        children: [
            {
                path: "",
                component: OtherReturnOrderListComponent,
                name: "admin.other-return-order.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "",
                    breadcrumb: "",
                },
            },

            {
                path: "return-show/:id",
                component: OtherReturnShowComponent,
                name: "admin.other-return.show",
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
