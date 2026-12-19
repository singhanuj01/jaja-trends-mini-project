<template>
    <div class="col-12">
        <div class="p-6 rounded-xl mb-8 shadow-xs bg-white">

            <h3 class="mb-4">Withdraw Request</h3>
            <h3 class="mb-4 text-lg font-semibold">
                Customer: {{ customer?.name }}
            </h3>
            <div v-if="customer" class="mb-4 p-3 bg-gray-50 rounded">
                <p><strong>Bank Holder Name:</strong> {{ customer.bank_holder_name || '-' }}</p>
                <p><strong>Bank Name:</strong> {{ customer.bank_name || '-' }}</p>
                <p><strong>Account Number:</strong> {{ customer.account_number || '-' }}</p>
                <p><strong>IFSC Code:</strong> {{ customer.ifsc_code || '-' }}</p>
                <p><strong>UPI Address:</strong> {{ customer.upiaddress || '-' }}</p>
                <!-- <p><strong>Withdraw Amount:</strong> {{ customer.referr_earn_wallet || '-' }}</p> -->
            </div>
            <!-- Payment Method -->
            <div class="mb-3">
                <label class="block mb-1">Payment Method</label>
                <select v-model="form.payment_method" class="input">
                    <option value="">Select</option>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                    <option value="cheque">Cheque</option>
                </select>
            </div>

            <!-- Amount -->
            <div class="mb-3">
                <label class="block mb-1">Amount</label>
                <input type="number" v-model="form.amount" class="input" placeholder="Enter Amount">
            </div>

            <!-- UPI -->
            <div class="mb-3" v-if="form.payment_method === 'upi'">
                <label class="block mb-1">UPI Transaction ID</label>
                <input type="text" v-model="form.upi_id" class="input" placeholder="Enter UPI Txn ID">
            </div>

            <!-- Card -->
            <div class="mb-3" v-if="form.payment_method === 'card'">
                <label class="block mb-1">Card Last 4 Digit</label>
                <input type="text" v-model="form.card_no" class="input" placeholder="XXXX">
            </div>

            <!-- Cheque -->
            <div class="mb-3" v-if="form.payment_method === 'cheque'">
                <label class="block mb-1">Cheque Number</label>
                <input type="text" v-model="form.cheque_no" class="input" placeholder="Enter Cheque No">
            </div>

            <!-- Button -->
            <div class="flex justify-end mt-4">
                <button class="db-btn bg-primary text-white py-1 px-3" @click="submitPayment" :disabled="loading">

                    {{ loading ? "Saving..." : "Save Payment" }}
                </button>
            </div>

        </div>
    </div>
</template>

<script>
import alertService from "../../../services/alertService";

export default {
    name: "WithdrawShowComponent",

    data() {
        return {
            loading: false,

            form: {
                payment_method: "",
                amount: "",
                upi_id: "",
                card_no: "",
                cheque_no: "",
            }
        };
    },

    computed: {
        customer() {
            return this.$store.getters["customer/withdrawalShow"];
        },
        customers: function () {
            return this.$store.getters["customer/lists"];
        },
    },

    mounted() {
        this.$store.dispatch("customer/withdrawalShow", this.$route.params.id);
    },

    methods: {

        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },

        submitPayment() {

            if (!this.form.payment_method || !this.form.amount) {
                alertService.error("Payment method and amount required");
                return;
            }

            this.loading = true;

            const payload = {
                customer_id: this.$route.params.id,   //  URL se customer id
                payment_method: this.form.payment_method,
                amount: this.form.amount,
                upi_id: this.form.upi_id,
                card_no: this.form.card_no,
                cheque_no: this.form.cheque_no,
                withdraw_id: this.customer?.id,
            };

            this.$store.dispatch("customer/storePayment", payload)

                .then((res) => {

                    alertService.success("Payment Saved");

                    this.resetForm();

                })

                .catch((err) => {

                    alertService.error(
                        err.response?.data?.message || "Something went wrong"
                    );

                })

                .finally(() => {
                    this.loading = false;
                });
        },

        resetForm() {

            this.form = {
                payment_method: "",
                amount: "",
                upi_id: "",
                card_no: "",
                cheque_no: "",
            };

        }

    }
};
</script>

<style scoped>
.input {
    width: 100%;
    padding: 7px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
</style>