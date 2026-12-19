<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Create Customer Communication Campaign</h3>
                <router-link :to="{ name: 'admin.subscribers.communication' }" class="db-btn text-white bg-gray-600">
                    <span>Back</span>
                </router-link>
            </div>

            <form class="p-4 sm:p-5" @submit.prevent="submit">
                <div class="row">
                    <div class="col-12 md:col-6">
                        <label class="db-field-title required">Campaign Title</label>
                        <input v-model="form.title" class="db-field-control" :class="errors.title ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.title">{{ errors.title[0] }}</small>
                    </div>

                    <div class="col-12 md:col-3">
                        <label class="db-field-title required">Channel</label>
                        <select v-model="form.channel" class="db-field-control" @change="loadCustomers">
                            <option value="email">Email</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>

                    <div class="col-12 md:col-3">
                        <label class="db-field-title required">Customer Group</label>
                        <select v-model="form.customer_group" class="db-field-control">
                            <option value="all">All Customers</option>
                            <option value="new">New Customers</option>
                            <option value="repeat">Repeat Customers</option>
                            <option value="custom">Custom Selected Customers</option>
                        </select>
                    </div>

                    <div class="col-12 md:col-6" v-if="form.channel === 'email'">
                        <label class="db-field-title required">Email Subject</label>
                        <input v-model="form.subject" class="db-field-control" :class="errors.subject ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.subject">{{ errors.subject[0] }}</small>
                    </div>

                    <div class="col-12 md:col-6" v-if="form.channel === 'whatsapp'">
                        <label class="db-field-title required">WhatsApp Template Name</label>
                        <input v-model="form.template_name" class="db-field-control" placeholder="festival_offer" :class="errors.template_name ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.template_name">{{ errors.template_name[0] }}</small>
                    </div>

                    <div class="col-12 md:col-6" v-if="form.channel === 'sms'">
                        <label class="db-field-title after:hidden">SMS Template</label>
                        <select v-model="selectedSmsTemplate" class="db-field-control mb-3" @change="applySmsTemplate">
                            <option value="">Custom Template ID</option>
                            <option v-for="template in smsTemplates" :key="template.id" :value="template.id">
                                {{ template.name }}
                            </option>
                        </select>
                        <label class="db-field-title after:hidden">MSG91 Template / Flow ID</label>
                        <input v-model="form.provider_template_id" class="db-field-control" placeholder="DLT approved template id" :class="errors.provider_template_id ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.provider_template_id">{{ errors.provider_template_id[0] }}</small>
                    </div>

                    <div class="col-12">
                        <label class="db-field-title required">Message Body</label>
                        <textarea v-model="form.message_body" rows="6" class="db-field-control" :maxlength="messageBodyMaxLength" :class="errors.message_body ? 'invalid' : ''"></textarea>
                        <small class="text-xs text-gray-500" v-if="form.channel === 'sms'">
                            {{ form.message_body.length }}/30 characters allowed for DLT SMS variable.
                        </small>
                        <small class="db-field-alert" v-if="errors.message_body">{{ errors.message_body[0] }}</small>
                    </div>

                    <div class="col-12 md:col-6">
                        <label class="db-field-title after:hidden">Product Link</label>
                        <input v-model="form.product_link" class="db-field-control" placeholder="https://..." :class="errors.product_link ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.product_link">{{ errors.product_link[0] }}</small>
                    </div>

                    <div class="col-12 md:col-6">
                        <label class="db-field-title after:hidden">Image Upload</label>
                        <input type="file" class="db-field-control" accept="image/*" @change="handleImage" />
                        <small class="db-field-alert" v-if="errors.image">{{ errors.image[0] }}</small>
                    </div>

                    <div class="col-12 md:col-3">
                        <label class="db-field-title required">Schedule</label>
                        <select v-model="form.schedule_type" class="db-field-control">
                            <option value="now">Send Now</option>
                           <!-- <option value="later">Schedule for Later</option> -->
                        </select>
                    </div>

                    <div class="col-12 md:col-3" v-if="form.schedule_type === 'later'">
                        <label class="db-field-title required">Schedule Date & Time</label>
                        <input type="datetime-local" v-model="form.schedule_time" class="db-field-control" :class="errors.schedule_time ? 'invalid' : ''" />
                        <small class="db-field-alert" v-if="errors.schedule_time">{{ errors.schedule_time[0] }}</small>
                    </div>

                    <div class="col-12" v-if="form.customer_group === 'custom'">
                        <label class="db-field-title required">Select Customers</label>
                        <input v-model="customerSearch" class="db-field-control mb-3" placeholder="Search name, email, or phone" @input="loadCustomers" />
                        <div class="db-table-responsive border rounded">
                            <table class="db-table stripe">
                                <thead class="db-table-head">
                                    <tr class="db-table-head-tr">
                                        <th class="db-table-head-th w-12">Pick</th>
                                        <th class="db-table-head-th">Name</th>
                                        <th class="db-table-head-th">Email</th>
                                        <th class="db-table-head-th">Phone</th>
                                        <th class="db-table-head-th">Consent</th>
                                    </tr>
                                </thead>
                                <tbody class="db-table-body">
                                    <tr class="db-table-body-tr" v-for="customer in customers" :key="customer.id">
                                        <td class="db-table-body-td">
                                            <input type="checkbox" :value="customer.id" v-model="form.customer_ids" />
                                        </td>
                                        <td class="db-table-body-td">{{ customer.name }}</td>
                                        <td class="db-table-body-td">{{ customer.email }}</td>
                                        <td class="db-table-body-td">{{ customer.country_code }}{{ customer.phone }}</td>
                                        <td class="db-table-body-td">{{ consentText(customer) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <small class="db-field-alert" v-if="errors.customer_ids">{{ errors.customer_ids[0] }}</small>
                    </div>

                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button class="db-btn text-white bg-primary">
                                <i class="lab lab-line-save lab-font-size-16"></i>
                                <span>{{ form.schedule_type === 'now' ? 'Send Campaign' : 'Schedule Campaign' }}</span>
                            </button>
                            <button type="button" class="db-btn text-white bg-gray-600" @click="reset">
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";

export default {
    name: "CreateCampaignComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: { isActive: false },
            errors: {},
            customerSearch: "",
            selectedSmsTemplate: "",
            smsTemplates: [
                {
                    id: "6a20ff47e705f68c59066154",
                    name: "Festival Offer",
                },
                {
                    id: "6a215069c49a1a93af0d4c22",
                    name: "Discount Offer",
                },
                {
                    id: "6a2150b0f0e1504f570b5413",
                    name: "New Launch",
                },
            ],
            form: {
                title: "",
                channel: "email",
                customer_group: "all",
                customer_ids: [],
                subject: "",
                template_name: "",
                provider_template_id: "",
                message_body: "",
                product_link: "",
                image: null,
                schedule_type: "now",
                schedule_time: "",
            },
        };
    },
    mounted() {
        this.loadCustomers();
    },
    computed: {
        customers() {
            return this.$store.getters["subscriber/campaignCustomers"];
        },
        messageBodyMaxLength() {
            return this.form.channel === "sms" ? 30 : 5000;
        },
    },
    methods: {
        handleImage(e) {
            this.form.image = e.target.files[0] || null;
        },
        loadCustomers() {
            this.$store.dispatch("subscriber/campaignCustomers", {
                search: this.customerSearch,
            });
        },
        applySmsTemplate() {
            this.form.provider_template_id = this.selectedSmsTemplate;
        },
        consentText(customer) {
            if (this.form.channel === "email") {
                return customer.email ? "Email available" : "No email";
            }
            if (this.form.channel === "whatsapp") {
                return customer.whatsapp_opt_in ? "WhatsApp opt-in" : "No WhatsApp opt-in";
            }
            return customer.sms_opt_in ? "SMS opt-in" : "No SMS opt-in";
        },
        submit() {
            this.loading.isActive = true;
            this.errors = {};

            const formData = new FormData();
            Object.keys(this.form).forEach((key) => {
                if (key === "customer_ids") {
                    this.form.customer_ids.forEach((id) => formData.append("customer_ids[]", id));
                    return;
                }
                if (this.form[key] !== null) {
                    formData.append(key, this.form[key]);
                }
            });

            this.$store.dispatch("subscriber/campaignSave", {
                form: formData,
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                },
            }).then(() => {
                alertService.success("Campaign saved successfully.");
                this.$router.push({ name: "admin.subscribers.communication" });
            }).catch((err) => {
                if (err.response && err.response.data && err.response.data.errors) {
                    this.errors = err.response.data.errors;
                }
                alertService.error(err.response?.data?.message || "Unable to save campaign.");
            }).finally(() => {
                this.loading.isActive = false;
            });
        },
        reset() {
            this.form = {
                title: "",
                channel: "email",
                customer_group: "all",
                customer_ids: [],
                subject: "",
                template_name: "",
                provider_template_id: "",
                message_body: "",
                product_link: "",
                image: null,
                schedule_type: "now",
                schedule_time: "",
            };
            this.selectedSmsTemplate = "";
            this.errors = {};
        },
    },
};
</script>
