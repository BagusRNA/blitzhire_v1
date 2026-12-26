export default function ApplicationLogo({ className = '', ...props }) {
    return (
        <img
            {...props}
            src="/images/logo-cbn-icon-gitlab-dark.png"
            alt="Cybers Blitz Nusantara"
            className={`object-contain ${className}`.trim()}
        />
    );
}
