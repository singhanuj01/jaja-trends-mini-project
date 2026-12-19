<template>
    <div v-if="show && supplier" class="payment-modal-overlay">
        <div class="payment-modal">
            <h3 class="mb-3">Supplier Payment</h3>
            <p><b>Supplier:</b> {{ supplier.supplier?.name }}</p>
            <p><b>Pending:</b> {{ formatAmount(supplier.total_due) }}</p>

            <div class="mb-3 mt-4">
                <label class="block mb-1">Date</label>
                <input type="datetime-local" v-model="form.date" class="input" />
            </div>
            <div class="mb-3">
                <label class="block mb-1">Payment Method</label>
                <select v-model="form.payment_method" class="input">
                    <option value="">Select</option>
                    <option :value="enums.CASH">Cash</option>
                    <option :value="enums.CHEQUE">Cheque</option>
                    <option :value="enums.CREDIT_CARD">Credit Card</option>
                    <option :value="enums.OTHERS">Others</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="block mb-1">Amount</label>
                <input type="number" class="input" v-model="form.amount" min="1" :max="supplier.total_due" />
            </div>
            <div class="mb-3">
                <label class="block mb-1">Reference No</label>
                <input type="text" v-model="form.reference_no" class="input" />
            </div>

            <div class="flex justify-end gap-2 mt-4">
                <button class="db-btn bg-gray-300" @click="$emit('close')">Close</button>
                <button class="db-btn bg-primary text-white py-1 px-3" @click="submit" :disabled="loading">
                    {{ loading ? "Saving..." : "Add Payment" }}
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import alertService from "../../../services/alertService";
import purchasePaymentMethodEnum from "../../../enums/modules/purchasePaymentMethodEnum";

export default {
    name: "PurchaseSupplierPaymentModal",
    props: {
        show: Boolean,
        supplier: Object,
    },
    data() {
        return {
            loading: false,
            enums: purchasePaymentMethodEnum,
            form: {
                date: "",
                payment_method: "",
                amount: "",
                reference_no: "",
            },
        };
    },
    watch: {
        supplier() {
            if (this.supplier) {
                this.form.amount = this.supplier.total_due;
                this.form.date = new Date().toISOString().slice(0, 16);
            }
        },
    },
    methods: {
        formatAmount(value) {
            return Number(value || 0).toFixed(2);
        },
        submit() {
            if (!this.form.date || !this.form.payment_method || !this.form.amount) {
                alertService.error("Date, payment method and amount required");
                return;
            }
            if (Number(this.form.amount) > Number(this.supplier.total_due)) {
                alertService.error("Amount cannot exceed pending balance");
                return;
            }

            this.loading = true;
            this.$store.dispatch("purchase/supplierPayment", {
                supplier_id: this.supplier.supplier.id,
                date: this.form.date,
                payment_method: this.form.payment_method,
                amount: this.form.amount,
                reference_no: this.form.reference_no,
            }).then((res) => {
                this.loading = false;
                alertService.success(res.data.message || "Payment saved");
                this.$emit("refresh");
                this.$emit("close");
            }).catch((err) => {
                this.loading = false;
                alertService.error(err.response?.data?.message || "Something went wrong");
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
