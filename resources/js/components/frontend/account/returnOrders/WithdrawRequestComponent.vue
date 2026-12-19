<template>
    <LoadingComponent :props="loading" />
    <div class="flex items-center gap-4 mb-7">
        <!-- <button @click.prevent="$router.back()" class="lab-line-undo text-xl font-bold text-primary"></button> -->
        <h2 class="capitalize text-xl font-bold text-primary">
            Withdraw Request
        </h2>
    </div>
    <form class="w-full d-block" @submit.prevent="save">
        <div class="rounded-2xl shadow-card p-4 bg-white">

            <div class="mb-4">
                <label for="upiaddress" class="capitalize font-medium mb-2">{{ $t("label.upiaddress")
                }}<span class="text-danger">*</span></label>
                <input type="text" id="upiaddress" class="field-control" v-model="form.upiaddress"
                    v-bind:class="errors.upiaddress ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.upiaddress">{{
                    errors.upiaddress
                    }}</small>
            </div>
            <!-- Bank Name -->
            <div class="mb-4">
                <label for="bank_name" class="capitalize font-medium mb-2">
                    Bank Name <span class="text-danger">*</span>
                </label>
                <input type="text" id="bank_name" class="field-control" v-model="form.bank_name"
                    :class="errors.bank_name ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.bank_name">
                    {{ errors.bank_name[0] }}
                </small>
            </div>

            <!-- Account Number -->
            <div class="mb-4">
                <label for="account_number" class="capitalize font-medium mb-2">
                    Account Number <span class="text-danger">*</span>
                </label>
                <input type="text" id="account_number" class="field-control" v-model="form.account_number"
                    :class="errors.account_number ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.account_number">
                    {{ errors.account_number[0] }}
                </small>
            </div>

            <!-- IFSC Code -->
            <div class="mb-4">
                <label for="ifsc_code" class="capitalize font-medium mb-2">
                    IFSC Code <span class="text-danger">*</span>
                </label>
                <input type="text" id="ifsc_code" class="field-control" v-model="form.ifsc_code"
                    :class="errors.ifsc_code ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.ifsc_code">
                    {{ errors.ifsc_code[0] }}
                </small>
            </div>

            <!-- Branch Name -->
            <div class="mb-4">
                <label for="branch_name" class="capitalize font-medium mb-2">
                    Account Holder Name <span class="text-danger">*</span>
                </label>
                <input type="text" id="branch_name" class="field-control" v-model="form.branch_name"
                    :class="errors.branch_name ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.branch_name">
                    {{ errors.branch_name[0] }}
                </small>
            </div>
            <div class="mb-4">
                <label for="withdraw_amount" class="capitalize font-medium mb-2">
                    Withdraw Amount <span class="text-danger">*</span>
                </label>
                <input type="text" id="withdraw_amount" class="field-control" v-model="form.withdraw_amount"
                    :class="errors.withdraw_amount ? 'invalid' : ''" />
                <small class="db-field-alert" v-if="errors.withdraw_amount">
                    {{ errors.withdraw_amount[0] }}
                </small>
            </div>

        </div>
        <div class="flex justify-center">
            <button type="submit" class="field-button inline-block font-semibold tracking-wide mb-6">
                Submit Request
            </button>
        </div>
    </form>
</template>

<script>
import LoadingComponent from "../../components/LoadingComponent";
import alertService from "../../../../services/alertService";
import appService from "../../../../services/appService";

export default {
    name: "WithdrawRequestComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },

            form: {

                upiaddress: "",
                bank_name: "",
                account_number: "",
                ifsc_code: "",
                branch_name: "",
                withdraw_amount: "",

            },


            errors: {},
        };
    },


    methods: {


        save() {
            try {

                const payload = {
                    id: this.$route.params.id,
                    upiaddress: this.form.upiaddress,
                    bank_name: this.form.bank_name,
                    account_number: this.form.account_number,
                    ifsc_code: this.form.ifsc_code,
                    branch_name: this.form.branch_name,
                    withdraw_amount: this.form.withdraw_amount,
                };

                this.loading.isActive = true;

                this.$store
                    .dispatch("frontendReturnAndRefund/storeWithdraw", payload)
                    .then((res) => {

                        this.loading.isActive = false;

                        alertService.successFlip(
                            1,
                            res.data.message,
                        );

                        // reset form
                        this.form = {
                            upiaddress: "",
                            bank_name: "",
                            account_number: "",
                            ifsc_code: "",
                            branch_name: "",
                            withdraw_amount: "",
                        };

                        this.errors = {};
                    })
                    .catch((err) => {

                        this.loading.isActive = false;

                        if (err.response?.data?.errors) {
                            this.errors = err.response.data.errors;
                        } else if (err.response?.data?.message) {
                            alertService.error(err.response.data.message);
                        }
                    });

            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err);
            }
        },
    },
};
</script>
