<template>
    <div class="db-card">
        <h3>Customer Ledger</h3>

        <table class="db-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Debit</th>
                    <th>Credit</th>
                    <th>Balance</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="row in customers" :key="row.user.id">
                    <td>{{ row.user.name }}</td>
                    <td>₹ {{ row.total_debit }}</td>
                    <td>₹ {{ row.total_credit }}</td>
                    <td>
                        <b :class="row.balance > 0 ? 'text-danger' : 'text-success'">
                            ₹ {{ row.balance }}
                        </b>
                    </td>
                    <td>
                        <button @click="openLedger(row.user)">
                            View
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <CustomerLedgerModal :show="showModal" :user="selectedUser" @close="showModal = false" />
    </div>
</template>

<script>
import CustomerLedgerModal from "./CustomerLedgerModal.vue";

export default {
    components: { CustomerLedgerModal },

    data() {
        return {
            customers: [],
            selectedUser: {},
            showModal: false
        };
    },

    mounted() {
        this.load();
    },

    methods: {
        async load() {
            const res = await axios.get('/admin/ledger/customers');
            this.customers = res.data;
        },

        openLedger(user) {
            this.selectedUser = user;
            this.showModal = true;
        }
    }
};
</script>
