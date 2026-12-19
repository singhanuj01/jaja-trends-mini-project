<template>
    <div v-if="show && order" class="payment-modal-overlay">
        <div class="payment-modal">
            <h3 class="mb-3">Manual Payment</h3>

            <p><b>Customer:</b> {{ order.user?.name || "Customer Ledger" }}</p>

            <!-- <p><b>Total Amount:</b> {{ order.total }}</p>
            <p><b>Total Paid:</b> {{ totalPaid }}</p>


            <p class="mb-3 text-red-600">
                <b>Remaining:</b> {{ order.due_amount }}
            </p> -->

            <!-- PAYMENT HISTORY -->
            <div v-if="order.payments && order.payments.length">

                <h4 class="mb-1">Payment History</h4>
                <ul class="text-sm">
                    <li v-for="(pay, index) in order.payments" :key="index">
                        • {{ pay.payment_method }} - {{ pay.amount }}
                    </li>
                </ul>
            </div>

            <!-- PAYMENT FORM -->
            <div v-if="remainingAmount > 0">
                <div class="mb-3 mt-4">
                    <label class="block mb-1">Payment Method</label>
                    <select v-model="form.payment_method" class="input">
                        <option value="">Select</option>
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="block mb-1">Amount</label>
                    <input type="number" class="input" v-model="form.amount" :placeholder="`Enter Amount`" />

                </div>

                <!-- UPI FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'upi'">
                    <label class="block mb-1">UPI Transaction ID</label>
                    <input type="text" v-model="form.upi_id" class="input" placeholder="Enter UPI Txn ID" />
                </div>

                <!-- CARD FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'card'">
                    <label class="block mb-1">Card Last 4 Digit</label>
                    <input type="text" v-model="form.card_no" class="input" placeholder="XXXX" />
                </div>

                <!-- CHEQUE FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'cheque'">
                    <label class="block mb-1">Cheque Number</label>
                    <input type="text" v-model="form.cheque_no" class="input" placeholder="Enter Cheque No" />
                </div>


                <!-- <div class="mb-3">
                    <label class="block mb-1">Reference No (optional)</label>
                    <input type="text" v-model="form.reference_no" class="input" placeholder="Txn / Ref No" />
                </div> -->
            </div>

            <p v-else class="text-green-600 font-semibold">
                ✔ Full payment received
            </p>

            <div v-if="remainingAmount <= 0">
                <div class="mb-3 mt-4">
                    <label class="block mb-1">Payment Method</label>
                    <select v-model="form.payment_method" class="input">
                        <option value="">Select</option>
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="block mb-1">Amount</label>
                    <input type="number" class="input" v-model="form.amount" :placeholder="`Enter Amount`" />

                </div>

                <!-- UPI FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'upi'">
                    <label class="block mb-1">UPI Transaction ID</label>
                    <input type="text" v-model="form.upi_id" class="input" placeholder="Enter UPI Txn ID" />
                </div>

                <!-- CARD FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'card'">
                    <label class="block mb-1">Card Last 4 Digit</label>
                    <input type="text" v-model="form.card_no" class="input" placeholder="XXXX" />
                </div>

                <!-- CHEQUE FIELD -->
                <div class="mb-3" v-if="form.payment_method === 'cheque'">
                    <label class="block mb-1">Cheque Number</label>
                    <input type="text" v-model="form.cheque_no" class="input" placeholder="Enter Cheque No" />
                </div>


                <!-- <div class="mb-3">
                    <label class="block mb-1">Reference No (optional)</label>
                    <input type="text" v-model="form.reference_no" class="input" placeholder="Txn / Ref No" />
                </div> -->
            </div>

            <!-- ACTION BUTTONS -->
            <div class="flex justify-end gap-2 mt-4">
                <button class="db-btn bg-gray-300" @click="$emit('close')">
                    Close
                </button>

                <button v-if="remainingAmount > 0" class="db-btn bg-primary text-white py-1 px-3" @click="submitPayment"
                    :disabled="loading">
                    {{ loading ? "Saving..." : "Add Payment" }}
                </button>

                <button v-if="remainingAmount <= 0" class="db-btn bg-primary text-white py-1 px-3"
                    @click="submitRefundPayment" :disabled="loading">
                    {{ loading ? "Saving..." : "Refund Payment" }}
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
export default {
    name: "PosOrderPaymentModal",

    props: {
        show: Boolean,
        order: Object,
    },

    data() {
        return {
            loading: false,
            form: {
                payment_method: "",
                amount: "",
                reference_no: "",
                upi_id: "",
                card_no: "",
                cheque_no: "",
            },
        };
    },

    computed: {
        totalPaid() {
            if (!this.order.payments) return 0;
            return this.order.payments.reduce(
                (sum, p) => sum + Number(p.amount),
                0,
            );
        },

        remainingAmount() {
            if (!this.order) return 0;

            const total = Number(this.order.total || 0);
            const paid = this.totalPaid;

            return total - paid;
        },

    },

    watch: {
        order() {
            if (this.order) {
                this.form.amount = this.remainingAmount;
            }
        },
    },

    methods: {
        submitPayment() {
            if (!this.form.payment_method || !this.form.amount) {
                alertService.error("Payment method & amount required");
                return;
            }

            if (this.form.amount > this.remainingAmount) {
                alertService.error("Amount cannot exceed remaining balance");
                return;
            }

            this.loading = true;

            // 🔹 REQUEST PAYLOAD
            this.$store.dispatch("posOrder/storePayment", {
                user_id: this.order.user.id,      // ✅ customer id
                total_amount: this.order.total,   // ✅ total (Vue se)
                paid_amount: this.form.amount,    // ✅ current payment
                payment_type: this.form.payment_method, // ✅ payment type
                reference_no: this.form.reference_no,
                upi_id: this.form.upi_id,
                card_no: this.form.card_no,
                cheque_no: this.form.cheque_no,
            })
                .then((res) => {
                    this.loading = false;
                    alertService.successFlip(
                        1,
                        res.data.message,
                    );
                    this.$emit("refresh");
                    this.$emit("close");
                })
                .catch((err) => {
                    this.loading = false;
                    alertService.error(
                        err.response?.data?.message || "Something went wrong",
                    );
                });
        },

        submitRefundPayment() {
            if (!this.form.payment_method || !this.form.amount) {
                alertService.error("Payment method & amount required");
                return;
            }

            this.loading = true;

            // 🔹 REQUEST PAYLOAD
            this.$store.dispatch("posOrder/storeRefundPayment", {
                user_id: this.order.user.id,      // ✅ customer id
                total_amount: this.order.total,   // ✅ total (Vue se)
                paid_amount: this.form.amount,    // ✅ current payment
                payment_type: this.form.payment_method, // ✅ payment type
                reference_no: this.form.reference_no,
                upi_id: this.form.upi_id,
                card_no: this.form.card_no,
                cheque_no: this.form.cheque_no,
            })
                .then((res) => {
                    this.loading = false;
                    alertService.successFlip(
                        1,
                        res.data.message,
                    );
                    this.$emit("refresh");
                    this.$emit("close");
                })
                .catch((err) => {
                    this.loading = false;
                    alertService.error(
                        err.response?.data?.message || "Something went wrong",
                    );
                });
        },

    },
};
</script>

<style scoped>
.payment-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.payment-modal {
    background: white;
    padding: 20px;
    width: 430px;
    border-radius: 8px;
}

.input {
    width: 100%;
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
</style>
