<template>
    <LoadingComponent :props="loading" />
    <SmSidebarModalCreateComponent :props="addButton" />

    <div id="sidebar" class="drawer">
        <div class="drawer-header">
            <h3 class="drawer-title">Advertisement</h3>
            <button class="fa-solid fa-xmark close-btn" @click="reset"></button>
        </div>
        <div class="drawer-body">
            <form @submit.prevent="save">
                <div class="form-row">
                    <div class="form-col-12 sm:form-col-6">
                        <label for="platform" class="db-field-title required">Platform</label>
                        <select id="platform" v-model="props.form.platform" class="db-field-control" :class="errors.platform ? 'invalid' : ''">
                            <option value="facebook">Facebook</option>
                            <option value="instagram">Instagram</option>
                            <option value="google">Google</option>
                            <option value="other">Other</option>
                        </select>
                        <small class="db-field-alert" v-if="errors.platform">{{ errors.platform[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="campaign_name" class="db-field-title required">Campaign Name</label>
                        <input id="campaign_name" v-model="props.form.campaign_name" type="text" class="db-field-control" :class="errors.campaign_name ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.campaign_name">{{ errors.campaign_name[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="ad_account_id" class="db-field-title">Ad Account ID</label>
                        <input id="ad_account_id" v-model="props.form.ad_account_id" type="text" class="db-field-control" :class="errors.ad_account_id ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.ad_account_id">{{ errors.ad_account_id[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="campaign_id" class="db-field-title">Campaign ID</label>
                        <input id="campaign_id" v-model="props.form.campaign_id" type="text" class="db-field-control" :class="errors.campaign_id ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.campaign_id">{{ errors.campaign_id[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="start_date" class="db-field-title">Start Date</label>
                        <input id="start_date" v-model="props.form.start_date" type="date" class="db-field-control" :class="errors.start_date ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.start_date">{{ errors.start_date[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="end_date" class="db-field-title">End Date</label>
                        <input id="end_date" v-model="props.form.end_date" type="date" class="db-field-control" :class="errors.end_date ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.end_date">{{ errors.end_date[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6" v-for="field in numberFields" :key="field.key">
                        <label :for="field.key" class="db-field-title">{{ field.label }}</label>
                        <input :id="field.key" v-model="props.form[field.key]" type="number" min="0" step="any" class="db-field-control" :class="errors[field.key] ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors[field.key]">{{ errors[field.key][0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="status" class="db-field-title required">Status</label>
                        <select id="status" v-model="props.form.status" class="db-field-control" :class="errors.status ? 'invalid' : ''">
                            <option value="active">Active</option>
                            <option value="paused">Paused</option>
                            <option value="completed">Completed</option>
                            <option value="draft">Draft</option>
                        </select>
                        <small class="db-field-alert" v-if="errors.status">{{ errors.status[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="source" class="db-field-title">Source</label>
                        <select id="source" v-model="props.form.source" class="db-field-control" :class="errors.source ? 'invalid' : ''">
                            <option value="manual">Manual</option>
                            <option value="facebook_api">Facebook API</option>
                            <option value="instagram_api">Instagram API</option>
                            <option value="google_api">Google API</option>
                        </select>
                        <small class="db-field-alert" v-if="errors.source">{{ errors.source[0] }}</small>
                    </div>

                    <div class="form-col-12">
                        <label for="notes" class="db-field-title">Notes</label>
                        <textarea id="notes" v-model="props.form.notes" class="db-field-control" :class="errors.notes ? 'invalid' : ''"></textarea>
                        <small class="db-field-alert" v-if="errors.notes">{{ errors.notes[0] }}</small>
                    </div>

                    <div class="form-col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button type="submit" class="db-btn py-2 text-white bg-primary">
                                <i class="lab lab-fill-save"></i>
                                <span>{{ $t("label.save") }}</span>
                            </button>
                            <button type="button" class="modal-btn-outline modal-close" @click="reset">
                                <i class="lab lab-fill-close-circle"></i>
                                <span>{{ $t("button.close") }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import SmSidebarModalCreateComponent from "../components/buttons/SmSidebarModalCreateComponent";
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "AdvertisementCreateComponent",
    components: { SmSidebarModalCreateComponent, LoadingComponent },
    props: ["props"],
    data() {
        return {
            loading: {
                isActive: false,
            },
            addButton: {
                title: "Add Advertisement",
            },
            errors: {},
            numberFields: [
                { key: "budget", label: "Budget" },
                { key: "spend", label: "Spend" },
                { key: "impressions", label: "Impressions" },
                { key: "reach", label: "Reach" },
                { key: "clicks", label: "Clicks" },
                { key: "conversions", label: "Conversions" },
                { key: "revenue", label: "Revenue" },
            ],
        };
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
        reset: function () {
            appService.sideDrawerHide();
            this.$store.dispatch("advertisement/reset").then().catch();
            this.errors = {};
            this.$props.props.form = this.emptyForm();
        },
        save: function () {
            try {
                const tempId = this.$store.getters["advertisement/temp"].temp_id;
                this.loading.isActive = true;
                this.$store.dispatch("advertisement/save", {
                    form: this.props.form,
                    search: this.props.search,
                }).then((res) => {
                    appService.sideDrawerHide();
                    this.loading.isActive = false;
                    alertService.successFlip(tempId === null ? 0 : 1, "Advertisement");
                    this.props.form = this.emptyForm();
                    this.errors = {};
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = err.response.data.errors;
                });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err);
            }
        },
    },
};
</script>
