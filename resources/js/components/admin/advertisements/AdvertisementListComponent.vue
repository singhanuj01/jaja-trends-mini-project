<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
            <div class="db-card p-4" v-for="item in summaryCards" :key="item.label">
                <div class="text-sm text-gray-500">{{ item.label }}</div>
                <div class="text-xl font-semibold mt-1">{{ item.value }}</div>
            </div>
        </div>

        <div class="db-card db-tab-div active">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Advertisement</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent />
                    <button type="button" class="db-btn h-[37px] text-white bg-primary" @click="syncAds">
                        <i class="lab lab-line-refresh"></i>
                        <span>Sync Ads</span>
                    </button>
                    <AdvertisementCreateComponent :props="props" />
                </div>
            </div>

            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="platform" class="db-field-title after:hidden">Platform</label>
                            <select id="platform" v-model="props.search.platform" class="db-field-control">
                                <option value="">--</option>
                                <option value="facebook">Facebook</option>
                                <option value="instagram">Instagram</option>
                                <option value="google">Google</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="campaign_name" class="db-field-title after:hidden">Campaign</label>
                            <input id="campaign_name" v-model="props.search.campaign_name" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="status" class="db-field-title after:hidden">Status</label>
                            <select id="status" v-model="props.search.status" class="db-field-control">
                                <option value="">--</option>
                                <option value="active">Active</option>
                                <option value="paused">Paused</option>
                                <option value="completed">Completed</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="source" class="db-field-title after:hidden">Source</label>
                            <select id="source" v-model="props.search.source" class="db-field-control">
                                <option value="">--</option>
                                <option value="manual">Manual</option>
                                <option value="facebook_api">Facebook API</option>
                                <option value="instagram_api">Instagram API</option>
                                <option value="google_api">Google API</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-line-search lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-line-cross lab-font-size-22"></i>
                                    <span>{{ $t("button.clear") }}</span>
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
                            <th class="db-table-head-th">Platform</th>
                            <th class="db-table-head-th">Campaign</th>
                            <th class="db-table-head-th">Spend</th>
                            <th class="db-table-head-th">Revenue</th>
                            <th class="db-table-head-th">Impressions</th>
                            <th class="db-table-head-th">Clicks</th>
                            <th class="db-table-head-th">CTR</th>
                            <th class="db-table-head-th">ROAS</th>
                            <th class="db-table-head-th">Status</th>
                            <th class="db-table-head-th">Action</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="advertisements.length > 0">
                        <tr class="db-table-body-tr" v-for="advertisement in advertisements" :key="advertisement.id">
                            <td class="db-table-body-td">{{ advertisement.platform_label }}</td>
                            <td class="db-table-body-td">
                                <div class="font-medium">{{ advertisement.campaign_name }}</div>
                                <div class="text-xs text-gray-500" v-if="advertisement.campaign_id">{{ advertisement.campaign_id }}</div>
                            </td>
                            <td class="db-table-body-td">{{ advertisement.currency_spend }}</td>
                            <td class="db-table-body-td">{{ advertisement.currency_revenue }}</td>
                            <td class="db-table-body-td">{{ advertisement.impressions }}</td>
                            <td class="db-table-body-td">{{ advertisement.clicks }}</td>
                            <td class="db-table-body-td">{{ advertisement.ctr }}%</td>
                            <td class="db-table-body-td">{{ advertisement.roas }}x</td>
                            <td class="db-table-body-td">
                                <span class="capitalize">{{ advertisement.status }}</span>
                            </td>
                            <td class="db-table-body-td">
                                <div class="flex justify-start items-center gap-1.5">
                                    <SmIconSidebarModalEditComponent @click="edit(advertisement)" />
                                    <SmIconDeleteComponent @click="destroy(advertisement.id)" />
                                </div>
                            </td>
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
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import AdvertisementCreateComponent from "./AdvertisementCreateComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import TableLimitComponent from "../components/TableLimitComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconSidebarModalEditComponent from "../components/buttons/SmIconSidebarModalEditComponent";
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";

export default {
    name: "AdvertisementListComponent",
    components: {
        LoadingComponent,
        AdvertisementCreateComponent,
        PaginationTextComponent,
        PaginationBox,
        PaginationSMBox,
        TableLimitComponent,
        FilterComponent,
        SmIconDeleteComponent,
        SmIconSidebarModalEditComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            props: {
                form: this.emptyForm(),
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    platform: "",
                    campaign_name: "",
                    status: "",
                    source: "",
                },
            },
        };
    },
    mounted() {
        this.list();
    },
    computed: {
        advertisements: function () {
            return this.$store.getters["advertisement/lists"];
        },
        pagination: function () {
            return this.$store.getters["advertisement/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["advertisement/page"];
        },
        summary: function () {
            return this.$store.getters["advertisement/summary"] || {};
        },
        summaryCards: function () {
            return [
                { label: "Campaigns", value: this.summary.campaigns || 0 },
                { label: "Spend", value: this.money(this.summary.spend || 0) },
                { label: "Revenue", value: this.money(this.summary.revenue || 0) },
                { label: "ROAS", value: `${this.summary.roas || 0}x` },
            ];
        },
    },
    methods: {
        emptyForm: function () {
            return {
                platform: "facebook",
                campaign_name: "",
                ad_account_id: "",
                campaign_id: "",
                start_date: "",
                end_date: "",
                budget: 0,
                spend: 0,
                impressions: 0,
                reach: 0,
                clicks: 0,
                conversions: 0,
                revenue: 0,
                status: "active",
                source: "manual",
                notes: "",
            };
        },
        money: function (value) {
            return Number(value).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.platform = "";
            this.props.search.campaign_name = "";
            this.props.search.status = "";
            this.props.search.source = "";
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            Promise.all([
                this.$store.dispatch("advertisement/lists", this.props.search),
                this.$store.dispatch("advertisement/summary", this.props.search),
            ]).then(() => {
                this.loading.isActive = false;
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        syncAds: function () {
            this.loading.isActive = true;
            this.$store.dispatch("advertisement/sync", this.props.search).then((res) => {
                this.loading.isActive = false;
                alertService.success(res.data.data.message);
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || "Unable to sync ads.");
            });
        },
        edit: function (advertisement) {
            appService.sideDrawerShow();
            this.$store.dispatch("advertisement/edit", advertisement.id).then(() => {
                this.props.form = {
                    platform: advertisement.platform,
                    campaign_name: advertisement.campaign_name,
                    ad_account_id: advertisement.ad_account_id,
                    campaign_id: advertisement.campaign_id,
                    start_date: advertisement.start_date,
                    end_date: advertisement.end_date,
                    budget: advertisement.budget,
                    spend: advertisement.spend,
                    impressions: advertisement.impressions,
                    reach: advertisement.reach,
                    clicks: advertisement.clicks,
                    conversions: advertisement.conversions,
                    revenue: advertisement.revenue,
                    status: advertisement.status,
                    source: advertisement.source,
                    notes: advertisement.notes,
                };
            }).catch((err) => {
                alertService.error(err.response.data.message);
            });
        },
        destroy: function (id) {
            appService.destroyConfirmation().then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("advertisement/destroy", {
                    id: id,
                    search: this.props.search,
                }).then(() => {
                    this.loading.isActive = false;
                    alertService.successFlip(null, "Advertisement");
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                });
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
    },
};
</script>
