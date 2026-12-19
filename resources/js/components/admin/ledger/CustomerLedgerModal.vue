<template>
    <div v-if="show" class="payment-modal">
        <h4>{{ user.name }} Ledger</h4>

        <input type="number" v-model="amount" placeholder="Enter payment amount" />

        <button @click="pay">Receive Payment</button>

        <table class="db-table mt-3">
            <tr v-for="l in ledger" :key="l.id">
                <td>{{ l.created_at }}</td>
                <td>{{ l.type }}</td>
                <td>₹ {{ l.amount }}</td>
            </tr>
        </table>

        <button @click="$emit('close')">Close</button>
    </div>
</template>

<script>
export default {
    props: ['show', 'user'],

    data() {
        return {
            ledger: [],
            amount: ''
        };
    },

    watch: {
        user(val) {
            if (val?.id) this.loadLedger();
        }
    },

    methods: {
        async loadLedger() {
            const res = await axios.get(`/admin/ledger/${this.user.id}`);
            this.ledger = res.data;
        },

        async pay() {
            await axios.post('/admin/ledger/payment', {
                user_id: this.user.id,
                amount: this.amount
            });

            this.amount = '';
            this.loadLedger();
            this.$emit('close');
        }
    }
};
</script>
