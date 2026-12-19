import AdvertisementComponent from "../../components/admin/advertisements/AdvertisementComponent";
import AdvertisementListComponent from "../../components/admin/advertisements/AdvertisementListComponent";

export default [
    {
        path: "/admin/advertisement",
        component: AdvertisementComponent,
        name: "admin.advertisement.root",
        redirect: { name: "admin.advertisement" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "",
            breadcrumb: "advertisement",
        },
        children: [
            {
                path: "",
                component: AdvertisementListComponent,
                name: "admin.advertisement",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "",
                    breadcrumb: "",
                },
            },
        ],
    },
];
