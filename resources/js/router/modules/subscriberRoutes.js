import SubscriberComponent from "../../components/admin/subscribers/SubscriberComponent";
import SubscriberListComponent from "../../components/admin/subscribers/SubscriberListComponent";
import CampaignListComponent from "../../components/admin/subscribers/CampaignListComponent";
import CreateCampaignComponent from "../../components/admin/subscribers/CreateCampaignComponent";

export default [
    {
        path: "/admin/subscribers",
        component: SubscriberComponent,
        name: "admin.subscribers",
        redirect: { name: "admin.subscribers.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "subscribers",
            breadcrumb: "subscribers",
        },
        children: [
            {
                path: "",
                component: SubscriberListComponent,
                name: "admin.subscribers.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "subscribers",
                    breadcrumb: "",
                },
            },
            {
                path: "communication",
                component: CampaignListComponent,
                name: "admin.subscribers.communication",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "subscribers",
                    breadcrumb: "customer_communication",
                },
            },
            {
                path: "communication/create",
                component: CreateCampaignComponent,
                name: "admin.subscribers.communication.create",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "subscribers",
                    breadcrumb: "create",
                },
            },
        ],
    },
];
