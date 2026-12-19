<template>
    <LoadingComponent :props="loading" />
    <div
        class="w-full max-w-3xl mx-auto rounded-2xl flex flex-col sm:flex-row overflow-hidden bg-white shadow-card mb-12 sm:mb-0">
        <!-- Responsive Image -->
        <img :src="APP_URL + '/images/required/auth.jpg'" alt="banners"
            class="w-full sm:w-auto sm:max-w-xs md:max-w-sm hidden sm:block object-cover" loading="lazy" />

        <!-- Form Section -->
        <form class="w-full p-4 sm:p-6" @submit.prevent="login">
            <!-- Heading -->
            <div class="text-center mb-6">
                <h3 class="capitalize text-2xl mb-2 font-bold text-primary">
                    {{ $t("label.sign_in") }}
                </h3>
                <p class="font-medium text-sm">
                    {{ $t("message.continue_shopping") }}
                </p>

                <!-- Error -->
                <div v-if="errors.validation"
                    class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 mt-4 rounded relative" role="alert">
                    <span class="block sm:inline">{{ errors.validation }}</span>
                    <span class="absolute top-0 bottom-0 right-0 px-4 py-3 cursor-pointer" @click="close">
                        <i class="lab lab-close-circle-line margin-top-5-px"></i>
                    </span>
                </div>
            </div>

            <!-- Email Input 
            <div class="mb-4">
                <label
                    for="formEmail"
                    class="text-sm font-medium capitalize mb-1 field-title required"
                >
                    {{ $t("label.email") }}
                </label>
                <input
                    v-model="form.email"
                    :class="errors.email ? 'invalid' : ''"
                    id="formEmail"
                    type="text"
                    class="w-full h-12 px-4 rounded-lg text-base border border-[#D9DBE9] focus:border-primary transition-all duration-300"
                />
                <small class="db-field-alert" v-if="errors.email_or_phone">
                    {{ errors.email_or_phone }}
                </small>
                <small
                    class="db-field-alert"
                    v-if="errors.email && !toggleValue"
                >
                    {{ errors.email[0] }}
                </small>
            </div> -->

            <!-- OR Divider 
            <div class="text-center font-semibold text-sm text-gray-500 my-2">
                OR
            </div> -->

            <!-- Phone Input -->
            <div class="mb-4">
                <label for="phone" class="text-sm font-medium capitalize mb-1 field-title required">
                    {{ $t("label.phone") }}
                </label>
                <div :class="errors.phone ? 'invalid' : ''"
                    class="flex items-center gap-1.5 px-4 h-12 rounded-lg border border-[#D9DBE9] focus-within:border-primary transition-all duration-300">
                    <div class="w-fit flex-shrink-0 relative dropdown-group">
                        <button type="button" class="flex items-center gap-1 dropdown-btn text-sm">
                            {{ flag }}
                            <span class="whitespace-nowrap text-xs">
                                {{ form.country_code }}
                            </span>
                            <i class="fa-solid fa-caret-down text-xs"></i>
                        </button>
                        <ul
                            class="p-1.5 w-24 rounded-lg shadow-xl absolute top-8 -left-4 z-10 border border-gray-200 bg-white hidden dropdown-list h-52 overflow-y-auto thin-scrolling">
                            <li v-for="countryCode in countryCodes" @click="countryCodeChange(countryCode)"
                                class="flex items-center gap-2 p-1.5 rounded-md cursor-pointer hover:bg-gray-100">
                                {{ countryCode.flag_emoji }}
                                <span class="whitespace-nowrap text-xs">
                                    {{ countryCode.calling_code }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <input v-model="form.phone" v-on:keypress="phoneNumber($event)"
                        v-bind:class="errors.phone ? 'invalid' : ''" type="text" id="phone"
                        class="pl-2 text-sm w-full h-full" />
                </div>
                <small class="db-field-alert" v-if="errors.phone">
                    {{ errors.phone[0] }}
                </small>
            </div>

            <!-- Password Input -->
            <div class="mb-4">
                <label for="formPassword" class="text-sm font-medium capitalize mb-1 field-title required">
                    {{ $t("label.password") }}
                </label>
                <input v-model="form.password" :class="errors.password ? 'invalid' : ''" id="formPassword"
                    type="password"
                    class="w-full h-12 px-4 rounded-lg text-base border border-[#D9DBE9] focus:border-primary transition-all duration-300" />
                <small class="db-field-alert" v-if="errors.password">
                    {{ errors.password[0] }}
                </small>
            </div>

            <!-- Remember + Forgot -->
            <div class="flex items-center justify-between mb-4 flex-wrap gap-y-2">
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="formRemember" class="custom-checkbox" />
                    <label for="formRemember" class="text-sm capitalize cursor-pointer">
                        {{ $t("label.remember_me") }}
                    </label>
                </div>
                <router-link :to="{ name: 'auth.forgotPassword' }" class="text-sm text-primary">
                    {{ $t("label.forgot_password") }}
                </router-link>
            </div>

            <!-- Submit Button -->
            <button type="submit"
                class="font-bold text-center w-full h-12 rounded-full bg-primary text-white capitalize transition-all hover:opacity-90">
                {{ $t("label.sign_in") }}
            </button>

            <!-- Sign Up Link -->
            <div class="flex items-center justify-center mt-4 text-sm">
                <span class="font-medium">{{
                    $t("message.dont_have_account")
                    }}</span>
                <router-link class="ml-2 capitalize font-bold text-primary" :to="{ name: 'auth.signup' }">
                    {{ $t("label.sign_up") }}
                </router-link>
            </div>

            <!-- Demo Accounts -->
            <div v-if="['true', 'TRUE', 'True', '1', 1].includes(demo)" class="mt-6">
                <h2 class="mb-4 text-center text-lg font-medium text-heading">
                    {{ $t("message.for_quick_demo") }}
                </h2>
                <nav class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <button type="button" @click.prevent="setupCredit('admin')"
                        class="w-full h-10 rounded-lg text-sm text-white bg-orange-500">
                        {{ $t("label.admin") }}
                    </button>
                    <button type="button" @click.prevent="setupCredit('customer')"
                        class="w-full h-10 rounded-lg text-sm text-white bg-emerald-500">
                        {{ $t("label.customer") }}
                    </button>
                    <button type="button" @click.prevent="setupCredit('manager')"
                        class="w-full h-10 rounded-lg text-sm text-white bg-sky-600">
                        {{ $t("label.manager") }}
                    </button>
                    <button type="button" @click.prevent="setupCredit('posOperator')"
                        class="w-full h-10 rounded-lg text-sm text-white bg-purple-500">
                        {{ $t("label.pos_operator") }}
                    </button>
                </nav>
            </div>
        </form>
    </div>
</template>

<script>
import router from "../../../router";
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import ENV from "../../../config/env";

export default {
    name: "LoginComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            form: {
                email: "",
                phone: "",
                country_code: "",
                password: "",
            },
            flag: "",
            errors: {},
            permissions: {},
            firstMenu: null,
            demo: ENV.DEMO,
            APP_URL: ENV.API_URL,
            toggleValue: false,
            inputLabel: this.$t("label.email"),
            inputButton: this.$t("label.use_phone_instead"),
        };
    },
    computed: {
        carts: function () {
            return this.$store.getters["frontendCart/lists"];
        },
        countryCodes: function () {
            return this.$store.getters["frontendCountryCode/lists"];
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store.dispatch("frontendCountryCode/lists");
        this.$store
            .dispatch("frontendSetting/lists")
            .then((res) => {
                this.$store
                    .dispatch(
                        "frontendCountryCode/show",
                        res.data.data.company_country_code
                    )
                    .then((res) => {
                        this.form.country_code = res.data.data.calling_code;
                        this.flag = res.data.data.flag_emoji;

                        this.loading.isActive = false;
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                    });
            })
            .catch((err) => {
                this.loading.isActive = false;
            });
    },
    methods: {
        phoneNumber(e) {
            return appService.phoneNumber(e);
        },
        login: function () {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("login", this.form)
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.success(res.data.message);
                        if (this.carts.length > 0) {
                            router.push({ name: "frontend.checkout" });
                        } else {
                            router.push({ name: "frontend.home" });
                        }
                        router.push({ name: "frontend.home" });
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        this.errors = err.response.data.errors;
                    });
            } catch (err) {
                this.loading.isActive = false;
            }
        },
        handleField: function () {
            this.toggleValue = !this.toggleValue;

            if (this.toggleValue) {
                this.form.email = "";
                this.inputLabel = this.$t("label.phone");
                this.inputButton = this.$t("label.use_email_instead");
            } else {
                this.form.phone = "";
                this.inputLabel = this.$t("label.email");
                this.inputButton = this.$t("label.use_phone_instead");
            }
        },
        countryCodeChange: function (e) {
            this.flag = e.flag_emoji;
            this.form.country_code = e.calling_code;
        },
        close: function () {
            this.errors = {};
        },
        setupCredit: function (e) {
            if (e === "admin") {
                this.form.email = "admin@example.com";
                this.form.password = "123456";
            } else if (e === "customer") {
                this.form.email = "customer@example.com";
                this.form.password = "123456";
            } else if (e === "manager") {
                this.form.email = "manager@example.com";
                this.form.password = "123456";
            } else if (e === "posOperator") {
                this.form.email = "posoperator@example.com";
                this.form.password = "123456";
            }
        },
    },
};
</script>
