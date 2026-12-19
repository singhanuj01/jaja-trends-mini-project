export default [
    {
        path: "/admin/pos-return-refund",
        name: "pos_return_refund",
        component: () =>
            import("../../components/admin/dashboard/DashboardComponent"),

        meta: {
            auth: true,
            isFrontend: false,
            permissionUrl: "pos-return-refund",
            breadcrumb: "POS Return & Refund",
        },
    },
];
