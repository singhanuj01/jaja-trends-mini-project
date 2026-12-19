<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Marketing / Customer Communication</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <router-link :to="{ name: 'admin.subscribers.communication.create' }" class="db-btn text-white bg-primary">
                        <i class="lab lab-line-plus lab-font-size-16"></i>
                        <span>Create Campaign</span>
                    </router-link>
                </div>
            </div>

            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5 w-full d-block" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title after:hidden">Channel</label>
                            <select v-model="props.search.channel" class="db-field-control">
                                <option value="">All</option>
                                <option value="email">Email</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="sms">SMS</option>
                            </select>
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title after:hidden">Status</label>
                            <select v-model="props.search.status" class="db-field-control">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-line-search lab-font-size-16"></i>
                                    <span>Search</span>
                                </button>
                                <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-line-cross lab-font-size-22"></i>
                                    <span>Clear</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Title</th>
                            <th class="db-table-head-th">Channel</th>
                            <th class="db-table-head-th">Group</th>
                            <th class="db-table-head-th">Status</th>
                            <th class="db-table-head-th">Delivery</th>
                            <th class="db-table-head-th">Schedule</th>
                            <th class="db-table-head-th">Created</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="campaigns.length > 0">
                        <tr class="db-table-body-tr" v-for="item in campaigns" :key="item.id">
                            <td class="db-table-body-td">
                                <button class="font-semibold text-primary" @click="show(item.id)">
                                    {{ item.title }}
                                </button>
                            </td>
                            <td class="db-table-body-td capitalize">{{ item.channel }}</td>
                            <td class="db-table-body-td capitalize">{{ item.customer_group }}</td>
                            <td class="db-table-body-td">
                                <span :class="statusClass(item.status)">{{ item.status }}</span>
                            </td>
                            <td class="db-table-body-td">
                                Sent {{ item.sent_logs || 0 }} / Failed {{ item.failed_logs || 0 }} / Total {{ item.total_logs || 0 }}
                            </td>
                            <td class="db-table-body-td">{{ item.schedule_time || 'Send Now' }}</td>
                            <td class="db-table-body-td">{{ item.created_at }}</td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" colspan="7">No campaigns found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>

        <div v-if="selected.id" class="db-card mt-6">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Delivery Status: {{ selected.title }}</h3>
            </div>
            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Customer</th>
                            <th class="db-table-head-th">Email</th>
                            <th class="db-table-head-th">Phone</th>
                            <th class="db-table-head-th">Status</th>
                            <th class="db-table-head-th">Sent At</th>
                            <th class="db-table-head-th">Response</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr class="db-table-body-tr" v-for="log in selected.logs" :key="log.id">
                            <td class="db-table-body-td">{{ log.customer_name }}</td>
                            <td class="db-table-body-td">{{ log.customer_email }}</td>
                            <td class="db-table-body-td">{{ log.customer_phone }}</td>
                            <td class="db-table-body-td">
                                <span :class="deliveryClass(log.delivery_status)">{{ log.delivery_status }}</span>
                            </td>
                            <td class="db-table-body-td">{{ log.sent_at || '-' }}</td>
                            <td class="db-table-body-td">{{ textShortener(log.response || '-', 80) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import TableLimitComponent from "../components/TableLimitComponent";
import appService from "../../../services/appService";

export default {
    name: "CampaignListComponent",
    components: {
        LoadingComponent,
        PaginationTextComponent,
        PaginationBox,
        PaginationSMBox,
        TableLimitComponent,
    },
    data() {
        return {
            loading: { isActive: false },
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    channel: "",
                    status: "",
                },
            },
            selected: {},
        };
    },
    mounted() {
        this.list();
    },
    computed: {
        campaigns() {
            return this.$store.getters["subscriber/campaigns"];
        },
        pagination() {
            return this.$store.getters["subscriber/campaignPagination"];
        },
        paginationPage() {
            return this.$store.getters["subscriber/campaignPage"];
        },
    },
    methods: {
        textShortener: appService.textShortener,
        list(page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("subscriber/campaignLists", this.props.search).finally(() => {
                this.loading.isActive = false;
            });
        },
        search() {
            this.list();
        },
        clear() {
            this.props.search.channel = "";
            this.props.search.status = "";
            this.list();
        },
        show(id) {
            this.loading.isActive = true;
            this.$store.dispatch("subscriber/campaignShow", id).then((res) => {
                this.selected = res.data.data;
            }).finally(() => {
                this.loading.isActive = false;
            });
        },
        statusClass(status) {
            return {
                "db-table-badge text-yellow-600 bg-yellow-100": status === "pending",
                "db-table-badge text-blue-600 bg-blue-100": status === "processing",
                "db-table-badge text-green-600 bg-green-100": status === "completed",
            };
        },
        deliveryClass(status) {
            return {
                "db-table-badge text-yellow-600 bg-yellow-100": status === "pending",
                "db-table-badge text-green-600 bg-green-100": status === "sent",
                "db-table-badge text-red-600 bg-red-100": status === "failed",
            };
        },
    },
};
</script>
