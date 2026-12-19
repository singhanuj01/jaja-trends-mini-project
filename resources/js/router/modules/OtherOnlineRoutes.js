import OtherOnlineComponent from "../../components/admin/multi_channel/OtherOnlineComponent";

export default [
    {
        path: "/admin/other-online",
        component: OtherOnlineComponent,
        name: "admin.other-online",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "",
        },
    },
];
