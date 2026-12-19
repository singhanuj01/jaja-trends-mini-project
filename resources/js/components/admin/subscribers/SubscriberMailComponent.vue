<template>
    <LoadingComponent :props="loading" />
    <SmSidebarModalCreateComponent :props="addButton" />

    <div id="sidebar" class="drawer">
        <div class="drawer-header">
            <h3 class="drawer-title">Customer Communication</h3>
            <button class="fa-solid fa-xmark close-btn" @click="reset"></button>
        </div>

        <div class="drawer-body">
            <form @submit.prevent="save">

                <!-- Campaign Title -->
                <div class="form-col-12">
                    <label class="db-field-title required">Campaign Title</label>
                    <input v-model="form.title" type="text" class="db-field-control" />
                </div>

                <!-- Customer Group -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title required">Customer Group</label>
                    <select v-model="form.customer_group" class="db-field-control">
                        <option value="all">All Customers</option>
                        <option value="new">New Customers</option>
                        <option value="repeat">Repeat Customers</option>
                        <option value="custom">Custom Selected</option>
                    </select>
                </div>

                <!-- Channel Selection -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title required">Select Channel</label>
                    <div class="flex gap-4 mt-2">
                        <label><input type="checkbox" value="email" v-model="form.channels" /> Email</label>
                        <label><input type="checkbox" value="whatsapp" v-model="form.channels" /> WhatsApp</label>
                        <label><input type="checkbox" value="sms" v-model="form.channels" /> SMS</label>
                    </div>
                </div>

                <!-- Email Subject -->
                <div v-if="form.channels.includes('email')" class="form-col-12 mt-3">
                    <label class="db-field-title required">Email Subject</label>
                    <input v-model="form.subject" type="text" class="db-field-control" />
                </div>

                <!-- Message -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title required">Message Body</label>
                    <textarea v-model="form.message" rows="4" class="db-field-control"></textarea>
                </div>

                <!-- Product Link -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title">Product Link</label>
                    <input v-model="form.product_link" type="text" class="db-field-control" />
                </div>

                <!-- Image Upload -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title">Upload Image</label>
                    <input type="file" @change="handleImage" class="db-field-control" />
                </div>

                <!-- Schedule -->
                <div class="form-col-12 mt-3">
                    <label class="db-field-title required">Schedule</label>
                    <select v-model="form.schedule_type" class="db-field-control">
                        <option value="now">Send Now</option>
                       <!--  <option value="later">Schedule for Later</option> -->
                    </select>
                </div>

                <div v-if="form.schedule_type === 'later'" class="form-col-12 mt-3">
                    <Datepicker v-model="form.schedule_time" />
                </div>

                <!-- Buttons -->
                <div class="form-col-12 mt-5">
                    <div class="flex gap-3">
                        <button type="submit" class="db-btn bg-primary text-white">
                            Send Campaign
                        </button>
                        <button type="button" class="modal-btn-outline" @click="reset">
                            Close
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</template>
<script>
import SmSidebarModalCreateComponent from "../components/buttons/SmSidebarModalCreateComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "MarketingCampaignComponent",
    components: { SmSidebarModalCreateComponent, LoadingComponent, Datepicker },

    data() {
        return {
            loading: { isActive: false },
            addButton: { title: "Create Campaign" },

            form: {
                title: "",
                customer_group: "all",
                channels: [],
                subject: "",
                message: "",
                product_link: "",
                image: null,
                schedule_type: "now",
                schedule_time: null,
            },

            errors: {}
        };
    },

    methods: {
        handleImage(e) {
            this.form.image = e.target.files[0];
        },

        reset() {
            appService.sideDrawerHide();
            this.form = {
                title: "",
                customer_group: "all",
                channels: [],
                subject: "",
                message: "",
                product_link: "",
                image: null,
                schedule_type: "now",
                schedule_time: null,
            };
            this.errors = {};
        },

        save() {
            this.loading.isActive = true;

            this.$store.dispatch("campaign/store", this.form)
                .then(() => {
                    this.loading.isActive = false;
                    alertService.successInfo(0, "Campaign Created Successfully");
                    this.reset();
                })
                .catch(err => {
                    this.loading.isActive = false;
                    this.errors = err.response?.data?.errors || {};
                });
        }
    }
};
</script>
