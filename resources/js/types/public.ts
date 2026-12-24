export type Operator = Record<
    | 'name'
    | 'address'
    | 'postal'
    | 'email'
    | 'website'
    | 'privacy_contact'
    | 'privacy_url',
    string
>;

export type PublicProps = {
    operator: Operator;
    retention: { runs: number; logs: number };
    repository: string;
    components: {
        id: string;
        group: string;
        name: string;
        use: string;
        license: string;
        url: string;
    }[];
};
