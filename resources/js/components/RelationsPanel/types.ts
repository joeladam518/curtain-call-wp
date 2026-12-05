import MemberType from '../../enums/MemberType';

export type RelationOption = {
    label: string;
    value: string;
};

export type RelationItem = {
    id: number;
    name: string;
    subtitle?: string | null;
    type: MemberType;
    role: string;
    order: number;
    thumbnailUrl?: string | null;
    editUrl?: string | null;
};

export type RelationAttachPayload = {
    id: number;
    type: MemberType;
    role: string;
    order: number;
};

export type RelationUpdatePayload = {
    id: number;
    type: MemberType;
    previousType?: MemberType;
    role: string;
    order: number;
};

export type RelationRemovePayload = {
    id: number;
    type: MemberType;
};

export type RelationReorderPayload = {
    type: MemberType;
    orderedItems: RelationItem[];
    changedItems: RelationItem[];
};
